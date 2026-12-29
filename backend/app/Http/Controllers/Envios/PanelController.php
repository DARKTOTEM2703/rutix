<?php

namespace App\Http\Controllers\Envios;

use App\Http\Controllers\Controller;
use App\Services\Envios\EnvioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function __invoke(Request $request, EnvioService $envios): JsonResponse
    {
        return response()->json(['estados' => $envios->totalesPorEstado($request->user())]);
    }
}
