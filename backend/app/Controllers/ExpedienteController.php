<?php

namespace App\Controllers;

use App\Enums\DocumentoExpediente;
use App\Models\User;
use App\Requests\DevolverExpedienteRequest;
use App\Requests\GuardarExpedienteRequest;
use App\Resources\ExpedienteResource;
use App\Resources\UsuarioResource;
use App\Services\ExpedienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpedienteController extends Controller
{
    public function __construct(private readonly ExpedienteService $expedientes) {}

    /** El del repartidor que inició sesión. */
    public function propio(Request $request): JsonResponse
    {
        abort_unless($request->user()->repartidor !== null, 403);

        return $this->responder($request->user());
    }

    public function store(GuardarExpedienteRequest $request): JsonResponse
    {
        $this->expedientes->enviar($request->user(), $request->datos(), $request->archivos());

        return response()->json(null, 201);
    }

    public function show(User $usuario): JsonResponse
    {
        Gate::authorize('repartidores.aprobar');
        abort_unless($usuario->repartidor !== null, 404);

        return $this->responder($usuario);
    }

    public function devolver(DevolverExpedienteRequest $request, User $usuario): Response
    {
        $this->expedientes->devolver($usuario, $request->user(), $request->validated('motivo'));

        return response()->noContent();
    }

    public function documento(Request $request, User $usuario, DocumentoExpediente $documento): StreamedResponse
    {
        abort_unless($request->user()->is($usuario) || $request->user()->can('repartidores.aprobar'), 403);
        $ruta = $this->expedientes->rutaDocumento($usuario, $documento);
        abort_unless($ruta !== null, 404);

        // Son identificaciones: no deben quedar en la caché del navegador ni de un intermediario.
        return Storage::disk('local')->response($ruta, headers: ['Cache-Control' => 'no-store, private']);
    }

    private function responder(User $usuario): JsonResponse
    {
        $expediente = $usuario->repartidor?->expediente;

        return response()->json([
            'usuario' => new UsuarioResource($usuario),
            'expediente' => $expediente ? new ExpedienteResource($expediente) : null,
        ]);
    }
}
