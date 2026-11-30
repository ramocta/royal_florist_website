<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BouquetSize extends Model
{
    protected $primaryKey = 'id_size';

    public $timestamps = false;

    protected $fillable = ['nama', 'min_bunga', 'max_bunga', 'harga_wrapping', 'biaya_pengerjaan', 'urutan', 'is_active'];
}
