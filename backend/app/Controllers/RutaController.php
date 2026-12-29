<?php

namespace App\Controllers;

use App\Resources\EnvioResource;
use App\Services\EnvioService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Paradas pendientes del repartidor que inició sesión. */
class RutaController extends Controller
{
    public function __invoke(Request $request, EnvioService $envios): AnonymousResourceCollection
    {
        abort_unless($request->user()->esRepartidorActivo(), 403);

        return EnvioResource::collection($envios->rutaDe($request->user()));
    }
}
