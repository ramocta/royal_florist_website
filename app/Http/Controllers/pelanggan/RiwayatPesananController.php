<?php

namespace App\Http\Controllers\pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RiwayatPesananController extends Controller
{
    private const KELOMPOK = [
        'diproses'     => ['menunggu_pembayaran', 'menunggu_dikonfirmasi', 'dikonfirmasi', 'diproses'],
        'siap_diambil' => ['siap_diambil'],
        'dikirim'      => ['dalam_pengiriman'],
        'selesai'      => ['selesai'],
        'dibatalkan'   => ['dibatalkan'],
    ];

    public function index(Request $request)
    {
        $filter = $request->query('status', 'semua');
        $cari   = ltrim(trim((string) $request->query('cari', '')), '#');
        $orders = $request->user()->orders();

        // Angka di tab tidak ikut terpengaruh pencarian
        $jumlah = ['semua' => (clone $orders)->count()];
        foreach (self::KELOMPOK as $kunci => $status) {
            $jumlah[$kunci] = (clone $orders)->whereIn('status_pesanan', $status)->count();
        }

        $daftar = $orders
            ->with(['items.product', 'statusHistory'])
            ->when(isset(self::KELOMPOK[$filter]), fn ($q) => $q->whereIn('status_pesanan', self::KELOMPOK[$filter]))
            ->when($cari !== '', fn ($q) => $q->where('no_invoice', 'like', '%' . addcslashes($cari, '%_\\') . '%'))
            ->latest('dibuat_pada')
            ->paginate(10)
            ->withQueryString();

        return view('pelanggan.riwayat-pesanan', compact('daftar', 'jumlah', 'filter', 'cari'));
    }

    /** Tampilkan bukti pembayaran milik pelanggan sendiri (tanpa bergantung pada storage:link). */
    public function bukti(Request $request, Order $order)
    {
        abort_unless($order->id_user === $request->user()->id_user, 403);
        abort_unless($order->bukti_pembayaran, 404);

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($order->bukti_pembayaran)) {
                return Storage::disk($disk)->response($order->bukti_pembayaran);
            }
        }

        abort(404, 'File bukti pembayaran tidak ditemukan.');
    }

    /**
     * Pelanggan membatalkan pesanannya sendiri.
     * Hanya boleh jika pesanan belum dikonfirmasi toko DAN belum dibayar (belum ada bukti).
     * Pengecekan diulang di server, jadi tombol di browser tidak bisa dilewati.
     */
    public function batal(Request $request, Order $order)
    {
        abort_unless($order->id_user === $request->user()->id_user, 403);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:100'],
        ]);

        $berhasil = DB::transaction(function () use ($order, $data, $request) {
            // Kunci barisnya, supaya dua permintaan bersamaan tidak membatalkan dua kali
            $order = Order::whereKey($order->getKey())->lockForUpdate()->first();

            $boleh = in_array($order->status_pesanan, ['menunggu_pembayaran', 'menunggu_dikonfirmasi'], true)
                && $order->status_pembayaran === 'belum_dibayar'
                && ! $order->bukti_pembayaran;

            if (! $boleh) {
                return false;
            }

            $order->update([
                'status_pesanan' => 'dibatalkan',
                'catatan_toko'   => 'Dibatalkan oleh pelanggan: ' . $data['alasan'],
            ]);

            $order->statusHistory()->create([
                'status_pesanan' => 'dibatalkan',
                'catatan'        => 'Dibatalkan oleh pelanggan: ' . $data['alasan'],
                'diubah_oleh'    => $request->user()->id_user,
            ]);

            // Kembalikan stok produk yang memakai stok
            foreach ($order->items()->with('product')->get() as $it) {
                if ($it->product && $it->product->pakai_stok) {
                    $it->product->increment('stok', $it->jumlah);
                }
            }

            return true;
        });

        if (! $berhasil) {
            return redirect()->route('pelanggan.riwayat')
                ->with('error', 'Pesanan ini tidak bisa dibatalkan sendiri. Silakan hubungi toko.');
        }

        return redirect()->route('pelanggan.riwayat')->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
