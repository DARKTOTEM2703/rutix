<?php

namespace App\Controllers;

use App\Requests\IniciarSesionRequest;
use App\Resources\UsuarioResource;
use App\Services\AsistenteService;
use App\Services\MarcaService;
use App\Services\SesionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SesionController extends Controller
{
    /** También entrega la cookie XSRF-TOKEN que la interfaz necesita para escribir. */
    public function show(Request $request): JsonResponse
    {
        $usuario = $request->user();

        return response()->json([
            'usuario' => $usuario ? new UsuarioResource($usuario->loadMissing('repartidor')) : null,
            'google' => (bool) config('services.google.client_id'),
            'asistente' => AsistenteService::disponible(),
            'marca' => app(MarcaService::class)->publica(),
        ]);
    }

    public function store(IniciarSesionRequest $request, SesionService $sesiones): UsuarioResource
    {
        $sesiones->entrar($request->validated('email'), $request->validated('password'), $request->ip());
        $request->session()->regenerate();

        return new UsuarioResource($request->user()->load('repartidor'));
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
