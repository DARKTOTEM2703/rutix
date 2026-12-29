<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $tipo
 * @property int $monto_centavos
 * @property Carbon $fecha
 */
#[Fillable(['tipo', 'concepto', 'categoria', 'monto_centavos', 'fecha'])]
class Movimiento extends Model
{
    protected $table = 'movimientos';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['monto_centavos' => 'integer', 'fecha' => 'date'];
    }
}
