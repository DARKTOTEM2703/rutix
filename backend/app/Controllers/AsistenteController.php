<?php

namespace App\Controllers;

use App\Requests\PreguntarRequest;
use App\Services\AsistenteService;
use Illuminate\Http\JsonResponse;

class AsistenteController extends Controller
{
    public function __invoke(PreguntarRequest $request, AsistenteService $asistente): JsonResponse
    {
        $usuario = $request->user();

        return response()->json(['respuesta' => $asistente->preguntar(
            $usuario, $usuario ? "u{$usuario->id}" : 'ip'.$request->ip(), $request->validated('mensaje'), $request->validated('historial', []), $request->ip(),
        )]);
    }
}
