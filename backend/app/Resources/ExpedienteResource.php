<?php

namespace App\Resources;

use App\Enums\DocumentoExpediente;
use App\Models\Expediente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expediente */
class ExpedienteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $usuarioId = $this->repartidor->user_id;

        return [
            'fecha_nacimiento' => $this->fecha_nacimiento->toDateString(),
            'edad' => $this->fecha_nacimiento->age,
            'tipo_licencia' => $this->tipo_licencia->value,
            'num_licencia' => $this->num_licencia,
            'licencia_vence' => $this->licencia_vence->toDateString(),
            'licencia_vencida' => $this->licenciaVencida(),
            'anos_experiencia' => $this->anos_experiencia,
            'tipo_vehiculo' => $this->tipo_vehiculo->value,
            'vehiculo' => $this->tipo_vehiculo->etiqueta(),
            'placa' => $this->repartidor->placa,
            'capacidad_toneladas' => (float) $this->capacidad_toneladas,
            'conocimiento_rutas' => $this->conocimiento_rutas,
            'certificacion_carga' => $this->certificacion_carga,
            'certificacion_medica' => $this->certificacion_medica,
            'carta_no_antecedentes' => $this->carta_no_antecedentes,
            'documentos' => array_map(fn (DocumentoExpediente $d) => [
                'tipo' => $d->value, 'url' => "/api/usuarios/{$usuarioId}/documentos/{$d->value}?v=".$this->enviado_en->getTimestamp(),
            ], DocumentoExpediente::cases()),
            'enviado_en' => $this->enviado_en->toIso8601String(),
            'motivo_devolucion' => $this->motivo_devolucion,
        ];
    }
}
