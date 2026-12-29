<?php

namespace App\Models;

use App\Enums\DocumentoExpediente;
use App\Enums\TipoLicencia;
use App\Enums\TipoVehiculo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Datos y documentos con los que se aprueba a un repartidor. Las rutas de los archivos
 * y la revisión quedan fuera de Fillable: solo cambian desde ExpedienteService.
 *
 * @property TipoVehiculo $tipo_vehiculo
 * @property TipoLicencia $tipo_licencia
 * @property Carbon $fecha_nacimiento
 * @property Carbon $licencia_vence
 * @property Carbon $enviado_en
 */
#[Fillable([
    'fecha_nacimiento', 'tipo_licencia', 'num_licencia', 'licencia_vence', 'anos_experiencia', 'tipo_vehiculo', 'capacidad_toneladas',
    'conocimiento_rutas', 'certificacion_carga', 'certificacion_medica', 'carta_no_antecedentes',
])]
#[Hidden(['num_licencia', 'foto', 'identificacion', 'licencia'])]
class Expediente extends Model
{
    protected $table = 'expedientes';

    /** @return BelongsTo<Repartidor, $this> */
    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(Repartidor::class);
    }

    public function licenciaVencida(): bool
    {
        return $this->licencia_vence->toDateString() < now('America/Mexico_City')->toDateString();
    }

    public function rutaDe(DocumentoExpediente $documento): string
    {
        return (string) $this->getAttribute($documento->value);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'num_licencia' => 'encrypted',
            'tipo_licencia' => TipoLicencia::class,
            'tipo_vehiculo' => TipoVehiculo::class,
            'fecha_nacimiento' => 'date',
            'licencia_vence' => 'date',
            'anos_experiencia' => 'integer',
            'conocimiento_rutas' => 'boolean',
            'certificacion_carga' => 'boolean',
            'certificacion_medica' => 'boolean',
            'carta_no_antecedentes' => 'boolean',
            'consentimiento_en' => 'datetime',
            'enviado_en' => 'datetime',
            'revisado_en' => 'datetime',
        ];
    }
}
