<?php

namespace App\Models;

use App\Enums\EstadoCuenta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property EstadoCuenta $estado */
#[Fillable(['telefono', 'vehiculo', 'placa'])]
class Repartidor extends Model
{
    protected $table = 'repartidores';

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasOne<Expediente, $this> */
    public function expediente(): HasOne
    {
        return $this->hasOne(Expediente::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estado' => EstadoCuenta::class];
    }
}
