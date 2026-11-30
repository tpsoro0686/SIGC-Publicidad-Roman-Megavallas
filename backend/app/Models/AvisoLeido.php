<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvisoLeido extends Model
{
    protected $table = 'avisos_leidos';

    protected $fillable = ['usuario_id', 'clave'];
}
