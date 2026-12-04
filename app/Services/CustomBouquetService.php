<?php

// app/Services/CustomBouquetService.php
namespace App\Services;

use App\Models\{BouquetSize, CustomBouquet, Product, RibbonColor, WrappingColor};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomBouquetService
{
    /** Hitung & validasi input dari halaman Custom Buket. Mengembalikan angka yang aman dipercaya. */
    public function hitung(array $data): array
    {
        $size = BouquetSize::where('is_active', true)->findOrFail($data['id_size']);

        // exists di Request tidak mengecek is_active, jadi dicek di sini
        if (isset($data['id_wrapping']) && ! WrappingColor::where('is_active', true)->whereKey($data['id_wrapping'])->exists()) {
            throw ValidationException::withMessages(['id_wrapping' => 'Warna wrapping tidak tersedia.']);
        }
        if (isset($data['id_ribbon']) && ! RibbonColor::where('is_active', true)->whereKey($data['id_ribbon'])->exists()) {
            throw ValidationException::withMessages(['id_ribbon' => 'Warna pita tidak tersedia.']);
        }

        $ids = collect($data['items'])->pluck('id_product');
        $products = Product::with(['category', 'subcategory'])
            ->whereIn('id_product', $ids)
            ->where('is_active', true)
            ->where('bisa_custom', true)
            ->get()->keyBy('id_product');

        $hargaBunga = 0;
        $slot = 0;
        $baris = [];

        foreach ($data['items'] as $row) {
            $p = $products->get($row['id_product']);
            if (! $p) {
                throw ValidationException::withMessages(['items' => 'Ada bunga yang tidak tersedia.']);
            }
            $qty = (int) $row['jumlah'];

            // sama dengan logika checkout: status Tersedia, dan stok cukup bila produk dihitung per stok
            if ($p->status !== 'Tersedia') {
                throw ValidationException::withMessages(['items' => "{$p->nama_produk} sedang out of stock."]);
            }
            if ($p->pakai_stok && $p->stok < $qty) {
                throw ValidationException::withMessages([
                    'items' => "Jumlah {$p->nama_produk} melebihi stok yang tersedia (stok: {$p->stok}).",
                ]);
            }

            $hargaSatuan = (int) $p->harga;
            $hargaBunga += $hargaSatuan * $qty;
            $slot       += $p->bobot_kapasitas * $qty;
            $baris[] = [
                'id_product'      => $p->id_product,
                'jumlah'          => $qty,
                'bobot_kapasitas' => $p->bobot_kapasitas,
                'harga_satuan'    => $hargaSatuan,
            ];
        }

        if ($slot < $size->min_bunga || $slot > $size->max_bunga) {
            throw ValidationException::withMessages([
                'items' => "Ukuran {$size->nama} harus berisi {$size->min_bunga}–{$size->max_bunga} bunga (sekarang {$slot}).",
            ]);
        }

        return [
            'size'             => $size,
            'items'            => $baris,
            'harga_bunga'      => $hargaBunga,
            'harga_wrapping'   => $size->harga_wrapping,
            'biaya_pengerjaan' => $size->biaya_pengerjaan,
            'total_harga'      => $hargaBunga + $size->harga_wrapping + $size->biaya_pengerjaan,
            'slot_terpakai'    => $slot,
        ];
    }

    /** Simpan rancangan sebagai draft. Status berubah ke 'dipesan' di CheckoutController. */
    public function simpan(int $idUser, array $data): CustomBouquet
    {
        $h = $this->hitung($data);
        $pakaiKartu = (bool) ($data['pakai_kartu'] ?? false);

        return DB::transaction(function () use ($idUser, $data, $h, $pakaiKartu) {
            $cb = CustomBouquet::create([
                'id_user'          => $idUser,
                'id_size'          => $data['id_size'],
                'id_wrapping'      => $data['id_wrapping'],
                'id_ribbon'        => $data['id_ribbon'],
                'pakai_kartu'      => $pakaiKartu,
                'isi_kartu'        => $pakaiKartu ? $data['isi_kartu'] : null,
                'pengirim_kartu'   => $pakaiKartu ? ($data['pengirim_kartu'] ?? null) : null,
                'catatan'          => $data['catatan'] ?? null,
                'harga_bunga'      => $h['harga_bunga'],
                'harga_wrapping'   => $h['harga_wrapping'],
                'biaya_pengerjaan' => $h['biaya_pengerjaan'],
                'total_harga'      => $h['total_harga'],
                'status'           => 'draft',   // harus 'draft': CheckoutController hanya mengambil status ini
            ]);
            $cb->items()->createMany($h['items']);

            return $cb;
        });
    }

    /**
     * Hitung ulang buket tersimpan memakai harga & stok TERBARU dari $produk.
     * Dipakai di checkout dengan produk yang sudah dikunci (lockForUpdate).
     */
    public function hitungDariProduk(CustomBouquet $cb, Collection $produk): array
    {
        $cb->loadMissing('items', 'size');

        $pesan = ($cb->size && $cb->size->is_active) ? null : 'Ukuran buket sudah tidak tersedia.';
        $total = 0;

        foreach ($cb->items as $it) {
            $p = $produk->get($it->id_product);
            $ada = $p && $p->bisa_custom && $p->status === 'Tersedia'
                && (! $p->pakai_stok || $p->stok >= $it->jumlah);

            if (! $ada) {
                $pesan ??= 'Ada bunga di buket custom Anda yang stoknya berubah. Silakan rancang ulang.';
                continue;
            }
            $total += (int) $p->harga * $it->jumlah;
        }

        if ($cb->size) {
            $total += $cb->size->harga_wrapping + $cb->size->biaya_pengerjaan;
        }

        return ['tersedia' => $pesan === null, 'harga' => $total, 'pesan' => $pesan];
    }

    /** Untuk tampilan (tanpa lock). */
    public function hitungUlang(CustomBouquet $cb): array
    {
        $cb->loadMissing('items.product.category', 'items.product.subcategory');

        return $this->hitungDariProduk(
            $cb,
            $cb->items->pluck('product')->filter()->keyBy('id_product')
        );
    }
}