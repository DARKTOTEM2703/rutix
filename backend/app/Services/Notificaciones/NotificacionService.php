<?php

namespace App\Services\Notificaciones;

use App\Models\Enums\EstadoEnvio;
use App\Models\User;

class NotificacionService
{
    /** @return array<string, mixed> */
    public function recientes(User $usuario): array
    {
        return [
            'sin_leer' => $usuario->unreadNotifications()->count(),
            'avisos' => $usuario->notifications()->limit(20)->get()->map(fn ($n) => [
                'id' => $n->id, 'numero' => $n->data['rastreo'] ?? null,
                'estado' => EstadoEnvio::tryFrom($n->data['estado'] ?? '')?->etiqueta(),
                'leida' => $n->read_at !== null, 'fecha' => $n->created_at?->toIso8601String(),
            ]),
        ];
    }

    public function marcarLeidas(User $usuario): void
    {
        $usuario->unreadNotifications()->update(['read_at' => now()]);
    }
}
