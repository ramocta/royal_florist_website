<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WrappingColor extends Model
{
  protected $primaryKey = 'id_wrapping';

  public $timestamps = false;

  protected $fillable = ['nama', 'kode_hex', 'is_active'];
}
