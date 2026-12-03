<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningBank extends Model
{
    protected $table = 'rekening_bank';
    protected $primaryKey = 'id_rekening';

    protected $fillable = ['nama_bank', 'nomor_rekening', 'atas_nama', 'is_active', 'diubah_oleh'];

    protected $casts = ['is_active' => 'boolean'];

    // Admin/karyawan yang terakhir mengubah rekening ini (null = akunnya sudah dihapus / tidak diketahui)
    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh', 'id_user');
    }

    /**
     * Rekening yang ditawarkan ke pelanggan: hanya yang aktif, urut dari yang paling dulu ditambahkan.
     * Dipakai di checkout (cek "ada rekening atau tidak") dan di halaman pembayaran (menampilkan daftarnya).
     */
    public function scopeTampil($query)
    {
        return $query->where('is_active', true)->orderBy('id_rekening');
    }
}
