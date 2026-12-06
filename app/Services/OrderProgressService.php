<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Exception;

class OrderProgressService
{
    public function getProgressSummary(): array
    {
        $counts = Order::selectRaw('status_pesanan, COUNT(*) as total')
            ->groupBy('status_pesanan')
            ->pluck('total', 'status_pesanan');

        $total       = $counts->sum();
        $diproses    = $counts['diproses'] ?? 0;
        $siapDiambil = $counts['siap_diambil'] ?? 0;
        $selesai     = $counts['selesai'] ?? 0;

        $perc = fn($n) => $total > 0 ? round(($n / $total) * 100) : 0;

        return [
            'cards' => [
                'total_pesanan'        => $total,
                'pesanan_diproses'     => $diproses,
                'pesanan_siap_diambil' => $siapDiambil,
                'pesanan_selesai'      => $selesai,
            ],
            'charts' => [
                'diproses'     => ['count' => $diproses,    'percentage' => $perc($diproses)],
                'siap_diambil' => ['count' => $siapDiambil, 'percentage' => $perc($siapDiambil)],
                'selesai'      => ['count' => $selesai,     'percentage' => $perc($selesai)],
            ],
        ];
    }

    public function getOrderList(?string $search = null, ?string $status = null, int $perPage = 5)
    {
        return Order::with('user')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('no_invoice', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($u) => $u->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($status && $status !== 'semua', fn($query) => $query->where('status_pesanan', $status))
            ->latest('dibuat_pada')
            ->paginate($perPage)
            ->withQueryString();
    }
    /**
     * Update status pesanan & catat ke statusHistory jika ada
     */
    public function updateStatus(int $idOrder, array $data): Order
    {
        return DB::transaction(function () use ($idOrder, $data) {
            $order = Order::findOrFail($idOrder);

            $order->update([
                'status_pesanan' => $data['status_pesanan']
            ]);

            // Jika relasi statusHistory ada, simpan jejak perubahannya
            if (method_exists($order, 'statusHistory')) {
                $order->statusHistory()->create([
                    'status'  => $data['status_pesanan'],
                    'catatan' => $data['catatan'] ?? 'Pembaruan status dari dashboard manajemen progress',
                ]);
            }

            return $order;
        });
    }
}
