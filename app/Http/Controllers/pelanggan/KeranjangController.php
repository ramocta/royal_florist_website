<?php

namespace App\Http\Controllers\pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\StokPesananService;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    // Estimasi ongkir tetap (sesuai desain). Ubah angkanya di sini kalau tarifnya berubah.
    private const ONGKIR = 0;

    // Halaman keranjang. Isi keranjang disimpan di browser (localStorage 'rf_cart'),
    // jadi halaman ini hanya menyiapkan tampilannya.
    public function index()
    {
        return view('pelanggan.keranjang', ['ongkir' => self::ONGKIR]);
    }

    // Data produk untuk id yang ada di keranjang, dipanggil lewat fetch().
    // Harga dan ketersediaan SELALU diambil dari database, bukan dari browser.
    public function data(Request $request)
    {
        // Lepas stok dari pesanan yang tidak dibayar lebih dari 24 jam
        app(StokPesananService::class)->batalkanKedaluwarsa();

        $ids = collect((array) $request->query('ids'))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(100)
            ->values();

        $found = Product::with(['category', 'subcategory'])
            ->whereIn('id_product', $ids)
            ->get()
            ->keyBy('id_product');

        $hasil = $ids->map(function ($id) use ($found) {
            $p = $found->get($id);

            // Produk sudah dihapus dari database
            if (! $p) {
                return [
                    'id'         => $id,
                    'nama'       => 'Produk tidak ditemukan',
                    'kategori'   => '',
                    'sub'        => null,
                    'harga'      => 0,
                    'foto_url'   => null,
                    'pakai_stok' => false,
                    'stok'       => 0,
                    'tersedia'   => false,
                    'alasan'     => 'Produk sudah tidak dijual',
                ];
            }

            $alasan = $p->alasanTidakBisaDipesan();

            return [
                'id'         => $p->id_product,
                'nama'       => $p->nama_produk,
                'kategori'   => optional($p->category)->category_name ?? '',
                'sub'        => optional($p->subcategory)->subcategory_name,
                'harga'      => (int) $p->harga,
                'foto_url'   => $p->foto_url,
                'pakai_stok' => $p->pakai_stok,
                'stok'       => (int) $p->stok,
                'tersedia'   => $alasan === null,
                'alasan'     => $alasan,
            ];
        })->values();

        return response()->json($hasil);
    }
}