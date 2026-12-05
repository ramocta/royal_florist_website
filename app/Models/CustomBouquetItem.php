<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomBouquetItem extends Model
{
    protected $primaryKey = 'id_cb_item';
    public $timestamps = false;
    protected $fillable = ['id_custom_bouquet','id_product','jumlah','bobot_kapasitas','harga_satuan'];
    public function product() { return $this->belongsTo(Product::class, 'id_product', 'id_product'); }
}
