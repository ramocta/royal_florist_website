<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RibbonColor extends Model
{
    protected $primaryKey = 'id_ribbon';

    public $timestamps = false;
    
    protected $fillable = ['nama', 'kode_hex', 'is_active'];
}
