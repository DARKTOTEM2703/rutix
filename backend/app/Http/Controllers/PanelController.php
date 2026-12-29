<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEnvio;
use App\Models\Envio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $conteos = Envio::query()->visiblesPara($request->user())
            ->toBase()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return response()->json(['estados' => array_map(fn (EstadoEnvio $e) => [
            'clave' => $e->value, 'etiqueta' => $e->etiqueta(), 'total' => (int) ($conteos[$e->value] ?? 0),
        ], EstadoEnvio::cases())]);
    }
}
