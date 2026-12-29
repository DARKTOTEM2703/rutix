<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['clave'])]
class Permiso extends Model
{
    protected $table = 'permisos';

    public $timestamps = false;
}
