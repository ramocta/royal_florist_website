<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// app/Models/CustomBouquet.php
class CustomBouquet extends Model
{
    protected $primaryKey = 'id_custom_bouquet';
    protected $fillable = [
        'id_user','id_size','id_wrapping','id_ribbon','pakai_kartu','isi_kartu',
        'pengirim_kartu','catatan','harga_bunga','harga_wrapping','biaya_pengerjaan',
        'total_harga','status',
    ];
    protected $casts = ['pakai_kartu' => 'boolean'];

    public function items()     { return $this->hasMany(CustomBouquetItem::class, 'id_custom_bouquet'); }
    public function size()      { return $this->belongsTo(BouquetSize::class, 'id_size'); }
    public function wrapping()  { return $this->belongsTo(WrappingColor::class, 'id_wrapping'); }
    public function ribbon()    { return $this->belongsTo(RibbonColor::class, 'id_ribbon'); }
}


// BouquetSize, WrappingColor, RibbonColor: model sederhana
// ($primaryKey sesuai migration, $timestamps = false, $fillable sesuai kolom)