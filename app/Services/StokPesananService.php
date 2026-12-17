<?php

namespace App\Services;

use App\Models\{CustomBouquet, Order, OrderStatusHistory, Product};
use Illuminate\Support\Facades\DB;

class StokPesananService
{
    /** Kembalikan stok semua item pesanan (produk biasa dan bunga custom buket). */
    public function kembalikan(Order $order): void
    {
        // Pesanan batal stoknya sudah dikembalikan
        if ($order->status_pesanan === 'dibatalkan') return;

        foreach ($order->items()->get() as $it) {
            if ($it->id_custom_bouquet) {
                $cb = CustomBouquet::with('items')->find($it->id_custom_bouquet);
                foreach ($cb?->items ?? [] as $bunga) {
                    $this->tambah($bunga->id_product, $bunga->jumlah * $it->jumlah);
                }
            } else {
                $this->tambah($it->id_product, $it->jumlah);
            }
        }
    }

    /** Batalkan pesanan pelanggan yang tidak dibayar dalam 24 jam, lalu kembalikan stoknya. */
    public function batalkanKedaluwarsa(): void
    {
        $ids = Order::where('no_invoice', 'like', 'RF-%')
            ->where('status_pesanan', 'menunggu_pembayaran')
            ->where('status_pembayaran', 'belum_dibayar')
            ->where('dibuat_pada', '<=', now()->subHours(24))
            ->pluck('id_order');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $order = Order::lockForUpdate()->find($id);

                if (! $order || $order->status_pesanan !== 'menunggu_pembayaran'
                    || $order->status_pembayaran !== 'belum_dibayar') {
                    return;
                }

                $this->kembalikan($order);
                $order->update(['status_pesanan' => 'dibatalkan']);

                OrderStatusHistory::create([
                    'id_order'       => $id,
                    'status_pesanan' => 'dibatalkan',
                    'catatan'        => 'Otomatis batal: tidak dibayar dalam 24 jam.',
                    'diubah_oleh'    => null,
                ]);
            });
        }
    }

    private function tambah(?int $idProduk, int $jumlah): void
    {
        Product::lockForUpdate()->find($idProduk)?->tambahStok($jumlah);
    }
}