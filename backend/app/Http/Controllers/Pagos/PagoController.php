<?php

namespace App\Http\Controllers\Pagos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pagos\CobrarEnvioRequest;
use App\Models\Envio;
use App\Services\Pagos\PagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PagoController extends Controller
{
    public function __construct(private readonly PagoService $pagos) {}

    public function pagar(Envio $envio): JsonResponse
    {
        Gate::authorize('pagar', $envio);

        return response()->json(['url' => $this->pagos->iniciar($envio)]);
    }

    public function cobrar(CobrarEnvioRequest $request, Envio $envio): Response
    {
        $this->pagos->registrarManual($envio, $request->user(), $request->validated('metodo'), $request->validated('referencia'));

        return response()->noContent();
    }
}
