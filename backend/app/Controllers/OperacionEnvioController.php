<?php

namespace App\Controllers;

use App\Enums\EstadoEnvio;
use App\Models\Envio;
use App\Requests\AsignarRepartidorRequest;
use App\Requests\CambiarEstadoEnvioRequest;
use App\Requests\EntregarEnvioRequest;
use App\Requests\UbicarEnvioRequest;
use App\Services\OperacionEnvioService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OperacionEnvioController extends Controller
{
    public function __construct(private readonly OperacionEnvioService $operaciones) {}

    public function estado(CambiarEstadoEnvioRequest $request, Envio $envio): Response
    {
        $destino = EstadoEnvio::from($request->validated('estado'));
        // Se autoriza aquí y no en el request: el permiso depende del estado ya validado.
        Gate::authorize('cambiarEstado', [$envio, $destino]);
        $this->operaciones->cambiarEstado($envio, $destino, $request->user(), $request->validated('nota'));

        return response()->noContent();
    }

    public function asignar(AsignarRepartidorRequest $request, Envio $envio): Response
    {
        $this->operaciones->asignarRepartidor($envio, (int) $request->validated('repartidor_id'), $request->user());

        return response()->noContent();
    }

    public function reenviarPin(Request $request, Envio $envio): Response
    {
        Gate::authorize('reenviarPin', $envio);
        $this->operaciones->reenviarPin($envio, $request->user());

        return response()->noContent();
    }

    public function entregar(EntregarEnvioRequest $request, Envio $envio): Response
    {
        $this->operaciones->entregar($envio, $request->validated('pin'), $request->user());

        return response()->noContent();
    }

    public function ubicar(UbicarEnvioRequest $request, Envio $envio): Response
    {
        $this->operaciones->ubicar($envio, $request->validated());

        return response()->noContent();
    }
}
