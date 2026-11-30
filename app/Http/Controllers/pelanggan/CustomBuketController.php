<?php

namespace App\Http\Controllers\pelanggan;

use App\Http\Controllers\Controller;
use App\Models\BouquetSize;
use App\Models\RibbonColor;
use App\Models\WrappingColor;
use App\Models\Product;
use App\Http\Requests\CustomBouquetRequest;
use App\Services\CustomBouquetService;

// app/Http/Controllers/Pelanggan/CustomBuketController.php
class CustomBuketController extends Controller
{
    public function __construct(private CustomBouquetService $service) {}

    public function index()
    {
        return view('pelanggan.custom-buket', [
            'sizes'     => BouquetSize::where('is_active', true)->orderBy('urutan')->get(),
            'bunga'     => Product::where('is_active', true)->where('bisa_custom', true)
                              ->with(['category','subcategory'])->get()
                              ->map(fn ($p) => [
                                  'id'     => $p->id_product,
                                  'nama'   => $p->nama_produk,
                                  'harga'  => (int) $p->harga,
                                  'bobot'  => $p->bobot_kapasitas,
                                  'foto'   => $p->foto_url,
                                  'maks'   => $p->pakai_stok ? $p->stok : 50,
                                  'ada'    => $p->status === 'Tersedia',
                              ]),
            'wrappings' => WrappingColor::where('is_active', true)->get(),
            'ribbons'   => RibbonColor::where('is_active', true)->get(),
        ]);
    }

    // dipakai untuk live total (opsional; hitungan di JS hanya untuk tampilan)
    public function hitung(CustomBouquetRequest $r)
    {
        $h = $this->service->hitung($r->validated());
        return response()->json(Arr::except($h, ['size','items']));
    }

    public function store(CustomBouquetRequest $r)
    {
        $cb = $this->service->simpan($r->user()->id_user, $r->validated());

        session(['custom_checkout' => ['id_cb' => $cb->id_custom_bouquet]]);
        session()->forget('beli_langsung');   // jangan bentrok dengan "Beli Sekarang"

        return response()->json([
            'ok'       => true,
            'redirect' => route('pelanggan.checkout', ['langsung' => 1]),   // sesuaikan nama route checkout Anda
        ]);
}
}