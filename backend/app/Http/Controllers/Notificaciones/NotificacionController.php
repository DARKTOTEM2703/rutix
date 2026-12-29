<?php

namespace App\Http\Controllers\Notificaciones;

use App\Http\Controllers\Controller;
use App\Services\Notificaciones\NotificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificacionController extends Controller
{
    public function __construct(private readonly NotificacionService $notificaciones) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->notificaciones->recientes($request->user()));
    }

    public function leer(Request $request): Response
    {
        $this->notificaciones->marcarLeidas($request->user());

        return response()->noContent();
    }
}
