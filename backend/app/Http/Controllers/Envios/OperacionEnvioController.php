<?php

namespace App\Http\Controllers\Envios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Envios\AsignarRepartidorRequest;
use App\Http\Requests\Envios\CambiarEstadoEnvioRequest;
use App\Http\Requests\Envios\EntregarEnvioRequest;
use App\Http\Requests\Envios\UbicarEnvioRequest;
use App\Models\Enums\EstadoEnvio;
use App\Models\Envio;
use App\Models\User;
use App\Services\Envios\OperacionEnvioService;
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
        $repartidor = User::query()->findOrFail($request->validated('repartidor_id'));
        $this->operaciones->asignarRepartidor($envio, $repartidor, $request->user());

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
