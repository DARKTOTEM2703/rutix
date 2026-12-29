<?php

namespace App\Models;

use App\Models\Enums\EstadoPago;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EstadoPago $estado
 * @property int $monto_centavos
 * @property int $envio_id
 */
#[Fillable(['sesion_externa', 'monto_centavos', 'moneda', 'metodo', 'referencia'])]
class Pago extends Model
{
    protected $table = 'pagos';

    /** @return BelongsTo<Envio, $this> */
    public function envio(): BelongsTo
    {
        return $this->belongsTo(Envio::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estado' => EstadoPago::class, 'pagado_en' => 'datetime', 'monto_centavos' => 'integer'];
    }
}
