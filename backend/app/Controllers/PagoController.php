<?php

namespace App\Controllers;

use App\Models\Envio;
use App\Requests\CobrarEnvioRequest;
use App\Requests\ReembolsarEnvioRequest;
use App\Services\PagoService;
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

    /** Al volver de la página de pago: pregunta a la pasarela sin esperar su aviso. */
    public function confirmar(Envio $envio): Response
    {
        Gate::authorize('pagar', $envio);
        $this->pagos->conciliar($envio);

        return response()->noContent();
    }

    public function reembolsar(ReembolsarEnvioRequest $request, Envio $envio): Response
    {
        $this->pagos->registrarReembolso($envio, $request->user(), $request->validated('referencia'));

        return response()->noContent();
    }

    public function cobrar(CobrarEnvioRequest $request, Envio $envio): Response
    {
        $this->pagos->registrarManual($envio, $request->user(), $request->validated('metodo'), $request->validated('referencia'));

        return response()->noContent();
    }
}
