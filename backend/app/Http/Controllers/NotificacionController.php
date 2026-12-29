<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEnvio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'sin_leer' => $request->user()->unreadNotifications()->count(),
            'avisos' => $request->user()->notifications()->limit(20)->get()->map(fn ($n) => [
                'id' => $n->id, 'numero' => $n->data['rastreo'] ?? null,
                'estado' => EstadoEnvio::tryFrom($n->data['estado'] ?? '')?->etiqueta(),
                'leida' => $n->read_at !== null, 'fecha' => $n->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function leer(Request $request): Response
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }
}
