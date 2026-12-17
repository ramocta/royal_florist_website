<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ValidasiStokService
{
    /**
     * Cek ulang semua item keranjang langsung dari database.
     *
     * @param  array $items   [id_product => jumlah]
     * @param  bool  $kurangi true = stok langsung dikurangi di sini.
     *                        Biarkan false kalau pengurangan stok sudah
     *                        dilakukan di tempat lain (mis. proses pembuatan pesanan).
     * @throws ValidationException kalau ada item yang tidak bisa dipesan
     */
    public function pastikanBisaDipesan(array $items, bool $kurangi = false): void
    {
        DB::transaction(function () use ($items, $kurangi) {
            foreach ($items as $id => $qty) {
                $qty = (int) $qty;

                $p = Product::with(['category', 'subcategory'])
                    ->lockForUpdate()
                    ->find((int) $id);

                if ($qty < 1) {
                    $alasan = 'Jumlah tidak valid';
                } elseif (! $p) {
                    $alasan = 'Produk sudah tidak dijual';
                } else {
                    $alasan = $p->alasanTidakBisaDipesan($qty);
                }

                if ($alasan) {
                    throw ValidationException::withMessages([
                        'keranjang' => ($p->nama_produk ?? 'Produk') . ': ' . $alasan,
                    ]);
                }

                if ($kurangi) {
                    $p->kurangiStok($qty);
                }
            }
        });
    }
}