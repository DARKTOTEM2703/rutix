<?php

namespace App\Http\Controllers;

use App\Services\EnvioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function __invoke(Request $request, EnvioService $envios): JsonResponse
    {
        return response()->json(['estados' => $envios->totalesPorEstado($request->user())]);
    }
}
