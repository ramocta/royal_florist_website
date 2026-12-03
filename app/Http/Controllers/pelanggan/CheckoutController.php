<?php

namespace App\Http\Controllers\pelanggan;

use App\Http\Controllers\Controller;
use App\Models\AlamatPengiriman;
use App\Models\CustomBouquet;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\RekeningBank;
use App\Services\CustomBouquetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private CustomBouquetService $custom) {}

    // Ongkir tetap. Samakan dengan KeranjangController::ONGKIR dan konstanta COURIER di checkout.blade.php.
    private const ONGKIR = 20000;

    private const MAKS_JENIS_PRODUK = 50;   // batas jumlah jenis produk dalam satu pesanan
    private const MAKS_JUMLAH       = 99;   // batas jumlah per produk

    // Metode bayar yang boleh dipilih pelanggan kalau pesanan DIKIRIM. Ambil di toko selalu bayar di kasir.
    private const METODE_ONLINE = ['QRIS', 'transfer_bank'];

    public function index(Request $request)
    {
        $pelanggan = auth()->user();

        // Mengambil semua alamat milik pelanggan yang sedang login.
        // Alamat utama ditampilkan paling atas.
        $daftarAlamat = AlamatPengiriman::where('id_user', $pelanggan->id_user)
            ->orderByDesc('is_utama')
            ->orderByDesc('created_at')
            ->get();

        // Diisi kalau pelanggan menekan "Beli Sekarang" di halaman detail produk (null = checkout dari keranjang).
        // Hanya dipakai kalau URL membawa ?langsung=1. Kalau tidak, sisa session lama dibuang supaya
        // checkout dari keranjang tidak salah menampilkan produk "Beli Sekarang" yang pernah ditinggalkan.
        $beliLangsung = $request->boolean('langsung') ? session('beli_langsung') : null;

        if (! $beliLangsung) {
            session()->forget('beli_langsung');
        }

        // Custom buket: sama seperti "Beli Sekarang", hanya dipakai kalau URL membawa ?langsung=1
        $customCheckout = null;
        if ($request->boolean('langsung') && session('custom_checkout.id_cb')) {
            $customCheckout = $this->ambilCustom($request);
        }
        if ($customCheckout) {
            $beliLangsung = null;   // custom yang dipakai
        } else {
            session()->forget('custom_checkout');
        }

        // Transfer Bank baru ditawarkan kalau admin sudah punya minimal satu rekening aktif
        $transferTersedia = RekeningBank::tampil()->exists();

        return view('pelanggan.checkout', [
            'pelanggan'        => $pelanggan,
            'daftarAlamat'     => $daftarAlamat,
            'beliLangsung'     => $beliLangsung,
            'transferTersedia' => $transferTersedia,
            'customCheckout'   => $customCheckout ? $this->ringkasCustom($customCheckout) : null,
        ]);
    }

    /*
     * Tombol "Lanjut Bayar": membuat pesanan, lalu
     *   - dikirim (QRIS / transfer bank) -> halaman pembayaran untuk bayar + unggah bukti
     *   - bayar di toko (ambil)          -> riwayat pesanan
     *
     * Harga, ongkir, dan total SELALU dihitung ulang di sini dari database.
     * Dari browser hanya dipakai id produk, jumlahnya, jenis pengambilan, dan pilihan metode bayar
     * (pilihan metode bayar tetap divalidasi: harus salah satu dari METODE_ONLINE, dan hanya berlaku untuk pesanan dikirim).
     *
     * sumber = custom: satu buket rancangan pelanggan (id-nya dari session, bukan dari browser).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'jenis_pengambilan' => ['required', Rule::in(['dikirim', 'ambil_di_toko'])],
            // Wajib dipilih kalau pesanan dikirim. Kalau ambil di toko, nilainya diabaikan (selalu bayar di kasir).
            'metode_pembayaran' => ['nullable', 'required_if:jenis_pengambilan,dikirim', Rule::in([...self::METODE_ONLINE, 'bayar_di_toko'])],
            'sumber'            => ['nullable', Rule::in(['keranjang', 'langsung', 'custom'])],
            'id_alamat'         => ['nullable', 'integer'],
        ], [
            'metode_pembayaran.required_if' => 'Silakan pilih metode pembayaran terlebih dahulu.',
            'metode_pembayaran.in'          => 'Metode pembayaran tidak valid.',
        ]);

        $dikirim = $data['jenis_pengambilan'] === 'dikirim';
        $sumber  = $data['sumber'] ?? 'keranjang';

        $cbDraft = null;
        $items   = [];

        if ($sumber === 'custom') {
            $cbDraft = $this->ambilCustom($request);
            if (! $cbDraft) {
                return back()->withInput()
                    ->withErrors(['keranjang' => 'Rancangan custom buket tidak ditemukan. Silakan rancang ulang.']);
            }
        } else {
            $items = $this->ambilItem($request, $sumber);
            if (! $items) {
                return back()->withInput()
                    ->withErrors(['keranjang' => 'Keranjang masih kosong. Silakan pilih produk terlebih dahulu.']);
            }
        }

        // Alamat harus milik pelanggan ini (id_alamat dari browser tidak langsung dipercaya)
        $alamat = null;
        if ($dikirim) {
            $alamat = AlamatPengiriman::where('id_user', $user->id_user)
                ->where('id_alamat', $data['id_alamat'] ?? 0)
                ->first();

            if (! $alamat) {
                return back()->withInput()
                    ->withErrors(['id_alamat' => 'Silakan pilih alamat pengiriman yang valid.']);
            }
        }

        // Ambil di toko: selalu bayar di kasir. Dikirim: pakai pilihan pelanggan (QRIS / transfer bank), dicek ulang di sini.
        $metode = $dikirim ? $data['metode_pembayaran'] : 'bayar_di_toko';

        if ($dikirim && ! in_array($metode, self::METODE_ONLINE, true)) {
            return back()->withInput()
                ->withErrors(['metode_pembayaran' => 'Pesanan yang dikirim harus dibayar lewat QRIS atau transfer bank.']);
        }

        // Jangan buat pesanan transfer kalau tidak ada rekening aktif: pelanggan tidak akan tahu harus transfer ke mana
        if ($metode === 'transfer_bank' && ! RekeningBank::tampil()->exists()) {
            return back()->withInput()
                ->withErrors(['metode_pembayaran' => 'Transfer bank belum tersedia saat ini. Silakan pilih QRIS.']);
        }

        try {
            $order = DB::transaction(function () use ($user, $items, $dikirim, $metode, $alamat, $sumber, $cbDraft) {
                // Kunci baris produk selama transaksi, supaya dua pembeli tidak bisa merebut stok yang sama
                $idLock = $cbDraft ? $cbDraft->items->pluck('id_product')->all() : array_keys($items);
                $produk = Product::whereIn('id_product', $idLock)->lockForUpdate()->get()->keyBy('id_product');

                $subtotal = 0;
                $baris    = [];
                $cb       = null;
                $hCustom  = null;

                if ($cbDraft) {
                    // Kunci draft: klik ganda "Lanjut Bayar" tidak akan membuat dua pesanan
                    $cb = CustomBouquet::where('id_custom_bouquet', $cbDraft->id_custom_bouquet)
                        ->where('id_user', $user->id_user)
                        ->where('status', 'draft')
                        ->lockForUpdate()
                        ->first();

                    if (! $cb) {
                        throw new \DomainException('Rancangan custom buket ini sudah diproses.');
                    }

                    // Harga & stok dihitung dari produk yang sudah dikunci di atas
                    $hCustom = $this->custom->hitungDariProduk($cb, $produk);
                    if (! $hCustom['tersedia']) {
                        throw new \DomainException($hCustom['pesan']);
                    }

                    $subtotal = $hCustom['harga'];
                } else {
                    foreach ($items as $idProduk => $jumlah) {
                        $p = $produk[$idProduk] ?? null;

                        if (! $p || $p->status !== 'Tersedia') {
                            throw new \DomainException('Ada produk di pesanan yang sudah tidak tersedia. Silakan periksa keranjang Anda.');
                        }
                        if ($p->pakai_stok && $jumlah > $p->stok) {
                            throw new \DomainException("Stok {$p->nama_produk} tinggal {$p->stok}. Kurangi jumlah pesanan.");
                        }

                        $harga     = (float) $p->harga;
                        $subtotal += $harga * $jumlah;
                        $baris[]   = ['produk' => $p, 'jumlah' => $jumlah, 'harga' => $harga];
                    }
                }

                $order = new Order();
                // forceFill: semua nilainya dibuat server sendiri, tidak ada yang berasal dari input pengguna
                $order->forceFill([
                    'no_invoice'        => $this->buatNoInvoice(),
                    'id_user'           => $user->id_user,
                    'metode_pembayaran' => $metode,
                    'jenis_pengambilan' => $dikirim ? 'dikirim' : 'ambil_di_toko',
                    'alamat_tujuan'     => $alamat ? $this->teksAlamat($alamat) : null,
                    'status_pembayaran' => 'belum_dibayar',
                    // QRIS: menunggu pembayaran + bukti. Bayar di toko: langsung menunggu dikonfirmasi kasir.
                    'status_pesanan'    => $dikirim ? 'menunggu_pembayaran' : 'menunggu_dikonfirmasi',
                    'total_harga'       => $subtotal + ($dikirim ? self::ONGKIR : 0),
                ])->save();

                // Item custom buket: satu baris order, jumlah 1, harga = total buket
                if ($cb) {
                    OrderItem::create([
                        'id_order'          => $order->id_order,
                        'id_product'        => null,
                        'id_custom_bouquet' => $cb->id_custom_bouquet,
                        'jumlah'            => 1,
                        'harga_satuan'      => $hCustom['harga'],
                    ]);

                    // Stok bunga yang dihitung per stok langsung dikurangi (ditahan untuk pesanan ini)
                    foreach ($cb->items as $it) {
                        if ($produk[$it->id_product]->pakai_stok) {
                            Product::where('id_product', $it->id_product)->decrement('stok', $it->jumlah);
                        }
                    }

                    $cb->update(['status' => 'dipesan', 'total_harga' => $hCustom['harga']]);
                }

                foreach ($baris as $b) {
                    OrderItem::create([
                        'id_order'     => $order->id_order,
                        'id_product'   => $b['produk']->id_product,
                        'jumlah'       => $b['jumlah'],
                        'harga_satuan' => $b['harga'],   // harga saat dibeli, supaya tidak berubah kalau harga produk diubah nanti
                    ]);

                    // Stok langsung dikurangi (ditahan untuk pesanan ini). Kalau pesanan dibatalkan, stok perlu dikembalikan.
                    if ($b['produk']->pakai_stok) {
                        Product::where('id_product', $b['produk']->id_product)->decrement('stok', $b['jumlah']);
                    }
                }

                $labelMetode = ['QRIS' => 'QRIS', 'transfer_bank' => 'transfer bank', 'bayar_di_toko' => 'bayar di toko'][$metode];
                $catatan = 'Pesanan dibuat oleh pelanggan (' . ($dikirim ? 'dikirim kurir' : 'ambil di toko') . ", bayar: {$labelMetode}).";
                $wrapping = session('beli_langsung.wrapping');
                if ($sumber === 'langsung' && $wrapping) {
                    $catatan .= " Warna wrapping: {$wrapping}.";   // belum ada kolom khusus wrapping di order_items
                }

                // Detail rakitan untuk admin/florist
                if ($cbDraft) {
                    $isi = $cbDraft->items->map(fn ($i) => "{$i->jumlah} {$i->product->nama_produk}")->join(', ');
                    $catatan .= " Custom buket {$cbDraft->size->nama}: {$isi}."
                        . " Wrapping: {$cbDraft->wrapping->nama}."
                        . " Pita: {$cbDraft->ribbon->nama}."
                        . ($cbDraft->pakai_kartu ? " Kartu: \"{$cbDraft->isi_kartu}\"" . ($cbDraft->pengirim_kartu ? " (dari {$cbDraft->pengirim_kartu})" : '') . '.' : '')
                        . ($cbDraft->catatan ? " Catatan: {$cbDraft->catatan}." : '');
                }

                OrderStatusHistory::create([
                    'id_order'       => $order->id_order,
                    'status_pesanan' => $order->status_pesanan,
                    'catatan'        => $catatan,
                    'diubah_oleh'    => $user->id_user,
                ]);

                return $order;
            });
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['keranjang' => $e->getMessage()]);
        }

        if ($sumber === 'langsung') {
            session()->forget('beli_langsung');
        }
        if ($sumber === 'custom') {
            session()->forget('custom_checkout');
        }

        if ($dikirim) {
            return redirect()->route('pelanggan.pembayaran.show', $order);
        }

        return redirect()->route('pelanggan.riwayat')
            ->with('success', "Pesanan {$order->no_invoice} berhasil dibuat. Silakan bayar langsung di kasir saat mengambil pesanan.");
    }

    // Daftar produk dan jumlahnya: dari session (Beli Sekarang) atau dari keranjang yang dikirim browser
    private function ambilItem(Request $request, string $sumber): array
    {
        if ($sumber === 'langsung') {
            $s = session('beli_langsung');

            return $s ? [(int) $s['id_product'] => (int) $s['jumlah']] : [];
        }

        $mentah = json_decode((string) $request->input('cart_items'), true);
        if (! is_array($mentah)) {
            return [];
        }

        $items = [];
        foreach ($mentah as $baris) {
            $id     = (int) ($baris['id_product'] ?? 0);
            $jumlah = (int) ($baris['jumlah'] ?? 0);

            if ($id < 1 || $jumlah < 1) {
                continue;
            }

            // Produk yang sama muncul dua kali digabung, dan jumlahnya dibatasi
            $items[$id] = min(self::MAKS_JUMLAH, ($items[$id] ?? 0) + $jumlah);
        }

        return array_slice($items, 0, self::MAKS_JENIS_PRODUK, true);
    }

    // Draft custom buket milik user yang login, id-nya dari session (bukan dari browser)
    private function ambilCustom(Request $request): ?CustomBouquet
    {
        $id = (int) session('custom_checkout.id_cb');
        if (! $id) {
            return null;
        }

        return CustomBouquet::with('size', 'wrapping', 'ribbon', 'items.product.category', 'items.product.subcategory')
            ->where('id_custom_bouquet', $id)
            ->where('id_user', $request->user()->id_user)   // harus milik user ini
            ->where('status', 'draft')
            ->first();
    }

    // Data ringkas untuk ditampilkan di halaman checkout
    private function ringkasCustom(CustomBouquet $cb): array
    {
        $h = $this->custom->hitungUlang($cb);

        return [
            'nama'     => 'Custom Buket ' . $cb->size->nama,
            'bunga'    => $cb->items->map(fn ($i) => $i->jumlah . ' ' . $i->product->nama_produk)->all(),
            'wrapping' => $cb->wrapping->nama,
            'pita'     => $cb->ribbon->nama,
            'kartu'    => $cb->pakai_kartu ? $cb->isi_kartu : null,
            'catatan'  => $cb->catatan,
            'foto_url' => $cb->items->first()?->product?->foto_url,
            'harga'    => $h['harga'],
            'tersedia' => $h['tersedia'],
            'pesan'    => $h['pesan'],
        ];
    }

    // Format: RF-20261112-0001 (16 karakter, kolom no_invoice muat 20). Urutan naik per hari.
    private function buatNoInvoice(): string
    {
        $awalan   = 'RF-' . now()->format('Ymd') . '-';
        $terakhir = Order::where('no_invoice', 'like', $awalan . '%')->lockForUpdate()->max('no_invoice');
        $urut     = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    // Disalin sebagai teks ke pesanan, supaya alamat di pesanan tidak berubah kalau alamat tersimpan diubah atau dihapus
    private function teksAlamat(AlamatPengiriman $a): string
    {
        $teks = "{$a->nama_penerima} ({$a->nomor_hp}) - {$a->alamat_lengkap}, {$a->kota}";

        return Str::limit($teks, 255, '');   // kolom alamat_tujuan maksimal 255 karakter
    }
}