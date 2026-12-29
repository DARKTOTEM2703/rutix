<?php

namespace App\Controllers;

use App\Requests\ConsultarFinanzasRequest;
use App\Requests\GuardarMovimientoRequest;
use App\Services\FinanzaService;
use Illuminate\Http\JsonResponse;

class FinanzaController extends Controller
{
    public function __construct(private readonly FinanzaService $finanzas) {}

    public function index(ConsultarFinanzasRequest $request): JsonResponse
    {
        return response()->json($this->finanzas->resumenMensual($request->validated('mes')));
    }

    public function store(GuardarMovimientoRequest $request): JsonResponse
    {
        $movimiento = $this->finanzas->registrarMovimiento($request->user(), $request->validated());

        return response()->json(['id' => $movimiento->id], 201);
    }
}
