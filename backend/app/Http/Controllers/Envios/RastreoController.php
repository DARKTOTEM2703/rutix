<?php

namespace App\Http\Controllers\Envios;

use App\Http\Controllers\Controller;
use App\Models\EventoEnvio;
use App\Services\Envios\EnvioService;
use Illuminate\Http\JsonResponse;

/** Público: estados y fechas, nunca datos personales ni ubicación. */
class RastreoController extends Controller
{
    public function __invoke(string $numero, EnvioService $envios): JsonResponse
    {
        $envio = $envios->buscarParaRastreo($numero);
        abort_unless((bool) $envio, 404, 'No encontramos ese número de rastreo.');

        return response()->json([
            'numero' => $envio->numero_rastreo,
            'estado' => $envio->estado->etiqueta(),
            'eventos' => $envio->eventos->map(fn (EventoEnvio $e) => ['id' => $e->id, 'estado' => $e->estado->etiqueta(), 'fecha' => $e->created_at->toIso8601String()]),
        ]);
    }
}
