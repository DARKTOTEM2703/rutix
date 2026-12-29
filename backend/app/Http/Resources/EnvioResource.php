<?php

namespace App\Http\Resources;

use App\Models\Envio;
use App\Models\EventoEnvio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Envio */
class EnvioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'numero' => $this->numero_rastreo,
            'estado' => $this->estado->value,
            'estado_etiqueta' => $this->estado->etiqueta(),
            'estado_pago' => $this->estado_pago->value,
            'costo_centavos' => $this->costo_centavos,
            'urgente' => $this->urgente,
            'asegurado' => $this->asegurado,
            'contacto' => ['nombre' => $this->contacto_nombre, 'telefono' => $this->contacto_telefono],
            'origen' => $this->origen,
            'destino' => $this->destino,
            'tipo_paquete' => $this->tipo_paquete->etiqueta(),
            'peso_kg' => (float) $this->peso_kg,
            'distancia_km' => $this->distancia_km === null ? null : (float) $this->distancia_km,
            'descripcion' => $this->descripcion,
            'notas' => $this->notas,
            'fecha_entrega' => $this->fecha_entrega?->toDateString(),
            'imagen' => $this->imagen ? "/api/envios/{$this->numero_rastreo}/imagen" : null,
            'ubicacion' => $this->lat === null ? null : ['lat' => (float) $this->lat, 'lng' => (float) $this->lng],
            'repartidor' => $this->whenLoaded('repartidor', fn () => $this->repartidor?->only(['id', 'name'])),
            'creado_en' => $this->created_at->toIso8601String(),
            'eventos' => $this->whenLoaded('eventos', fn () => $this->eventos->map(fn (EventoEnvio $e) => [
                'id' => $e->id, 'estado' => $e->estado->etiqueta(), 'nota' => $e->nota,
                'usuario' => $e->usuario?->name, 'fecha' => $e->created_at->toIso8601String(),
            ])),
        ];
    }
}
