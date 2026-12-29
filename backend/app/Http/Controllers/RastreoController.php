<?php

namespace App\Http\Controllers;

use App\Models\Envio;
use App\Models\EventoEnvio;
use Illuminate\Http\JsonResponse;

/** Público: estados y fechas, nunca datos personales ni ubicación. */
class RastreoController extends Controller
{
    public function __invoke(string $numero): JsonResponse
    {
        $envio = Envio::query()->select(['id', 'numero_rastreo', 'estado'])
            ->with('eventos:id,envio_id,estado,created_at')
            ->where('numero_rastreo', strtoupper($numero))->first();
        abort_unless((bool) $envio, 404, 'No encontramos ese número de rastreo.');

        return response()->json([
            'numero' => $envio->numero_rastreo,
            'estado' => $envio->estado->etiqueta(),
            'eventos' => $envio->eventos->map(fn (EventoEnvio $e) => ['id' => $e->id, 'estado' => $e->estado->etiqueta(), 'fecha' => $e->created_at->toIso8601String()]),
        ]);
    }
}
