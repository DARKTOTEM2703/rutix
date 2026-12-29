<?php

namespace App\Http\Controllers\Envios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Envios\FiltrarEnviosRequest;
use App\Http\Requests\Envios\GuardarEnvioRequest;
use App\Http\Resources\EnvioResource;
use App\Models\Envio;
use App\Services\Envios\EnvioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnvioController extends Controller
{
    public function __construct(private readonly EnvioService $envios) {}

    public function index(FiltrarEnviosRequest $request): AnonymousResourceCollection
    {
        return EnvioResource::collection($this->envios->listar($request->user(), $request->validated()));
    }

    public function cotizar(GuardarEnvioRequest $request): JsonResponse
    {
        $cotizacion = $this->envios->cotizar($request->datos());

        return response()->json(['costo_centavos' => $cotizacion->centavos, 'distancia_km' => $cotizacion->distanciaKm]);
    }

    public function store(GuardarEnvioRequest $request): JsonResponse
    {
        $envio = $this->envios->crear($request->user(), $request->datos(), $request->file('imagen'));

        return (new EnvioResource($envio))->response()->setStatusCode(201);
    }

    public function show(Request $request, Envio $envio): EnvioResource
    {
        Gate::authorize('view', $envio);
        $envio->load(['eventos.usuario:id,name', 'repartidor:id,name']);

        return (new EnvioResource($envio))->additional(['acciones' => $this->envios->accionesPara($request->user(), $envio)]);
    }

    public function imagen(Envio $envio): StreamedResponse
    {
        Gate::authorize('view', $envio);
        abort_unless($envio->imagen && Storage::disk('local')->exists($envio->imagen), 404);

        return Storage::disk('local')->response($envio->imagen);
    }
}
