<?php

namespace App\Models;

use App\Models\Enums\EstadoEnvio;
use App\Models\Enums\EstadoPago;
use App\Models\Enums\TipoPaquete;
use Database\Factories\EnvioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Costo, estado, pago y PIN no son asignables en masa: solo cambian desde App\Services.
 *
 * @property int $id
 * @property EstadoEnvio $estado
 * @property EstadoPago $estado_pago
 * @property TipoPaquete $tipo_paquete
 * @property int $costo_centavos
 * @property int $pin_intentos
 * @property Carbon|null $fecha_entrega
 * @property Carbon $created_at
 */
#[Fillable([
    'contacto_nombre', 'contacto_email', 'contacto_telefono', 'origen', 'destino', 'descripcion', 'notas',
    'fecha_entrega', 'tipo_paquete', 'peso_kg', 'valor_declarado_centavos', 'asegurado', 'urgente',
])]
#[Hidden(['pin_hash', 'pin_intentos'])]
class Envio extends Model
{
    /** @use HasFactory<EnvioFactory> */
    use HasFactory;

    protected $table = 'envios';

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /** @return BelongsTo<User, $this> */
    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repartidor_id');
    }

    /** @return HasMany<EventoEnvio, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(EventoEnvio::class)->latest('created_at')->latest('id');
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    /**
     * Limita la consulta a lo que el usuario puede ver. Debe coincidir con EnvioPolicy::view.
     *
     * @param  Builder<Envio>  $query
     */
    public function scopeVisiblesPara(Builder $query, User $usuario): void
    {
        if ($usuario->can('envios.ver_todos') || $usuario->can('bodega.inventario')) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('cliente_id', $usuario->id)
            ->orWhere('repartidor_id', $usuario->id));
    }

    public function registrarEvento(?User $actor, ?string $nota = null): void
    {
        $this->eventos()->create(['user_id' => $actor?->id, 'estado' => $this->estado, 'nota' => $nota]);
    }

    public function costoFormateado(): string
    {
        return '$'.number_format($this->costo_centavos / 100, 2).' MXN';
    }

    public function getRouteKeyName(): string
    {
        return 'numero_rastreo';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estado' => EstadoEnvio::class,
            'estado_pago' => EstadoPago::class,
            'tipo_paquete' => TipoPaquete::class,
            'asegurado' => 'boolean',
            'urgente' => 'boolean',
            'fecha_entrega' => 'date',
            'asignado_en' => 'datetime',
            'pagado_en' => 'datetime',
            'costo_centavos' => 'integer',
            'valor_declarado_centavos' => 'integer',
        ];
    }
}
