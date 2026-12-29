<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UsuarioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $propio = $request->user()?->id === $this->id;

        return [
            'id' => $this->id,
            'nombre' => $this->name,
            'email' => $this->email,
            'rol' => $this->rol_id->name,
            'rol_etiqueta' => $this->rol_id->etiqueta(),
            'estado' => ($this->repartidor->estado ?? $this->estado)->value,
            'vehiculo' => $this->repartidor?->vehiculo,
            'placa' => $this->repartidor?->placa,
            'telefono' => $this->repartidor?->telefono,
            'permisos' => $this->when($propio, fn () => $this->permisos()),
            'correo_verificado' => $this->when($propio, fn () => $this->hasVerifiedEmail()),
        ];
    }
}
