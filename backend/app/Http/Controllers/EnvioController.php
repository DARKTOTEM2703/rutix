<?php

namespace App\Http\Controllers;

use App\Acciones\CrearEnvio;
use App\Enums\EstadoCuenta;
use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Enums\TipoPaquete;
use App\Http\Requests\GuardarEnvioRequest;
use App\Http\Resources\EnvioResource;
use App\Models\Envio;
use App\Models\User;
use App\Services\CotizacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnvioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoEnvio::class)],
            'buscar' => ['nullable', 'string', 'max:50'],
        ]);

        return EnvioResource::collection(Envio::query()
            ->visiblesPara($request->user())
            ->with('repartidor:id,name')
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['buscar'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('numero_rastreo', strtoupper($t))
                ->orWhereLike('contacto_nombre', '%'.addcslashes($t, '%_\\').'%')))
            ->latest()->latest('id')
            ->paginate(20));
    }

    public function cotizar(GuardarEnvioRequest $request, CotizacionService $cotizador): JsonResponse
    {
        $d = $request->datos();
        $cotizacion = $cotizador->cotizar(
            $d['origen'], $d['destino'], TipoPaquete::from($d['tipo_paquete']), (float) $d['peso_kg'],
            $d['valor_declarado_centavos'], $d['asegurado'], $d['urgente'],
        );

        return response()->json(['costo_centavos' => $cotizacion->centavos, 'distancia_km' => $cotizacion->distanciaKm]);
    }

    public function store(GuardarEnvioRequest $request, CrearEnvio $crear): JsonResponse
    {
        $envio = $crear($request->user(), $request->datos(), $request->file('imagen'));

        return (new EnvioResource($envio))->response()->setStatusCode(201);
    }

    public function show(Request $request, Envio $envio): EnvioResource
    {
        Gate::authorize('view', $envio);
        $envio->load(['eventos.usuario:id,name', 'repartidor:id,name']);
        $pendiente = $envio->estado_pago === EstadoPago::Pendiente && $envio->estado !== EstadoEnvio::Cancelado;

        // La interfaz solo pinta lo que el servidor ya autorizó.
        return (new EnvioResource($envio))->additional(['acciones' => [
            'estados' => array_values(array_map(
                fn (EstadoEnvio $e) => ['clave' => $e->value, 'etiqueta' => $e->etiqueta()],
                array_filter($envio->estado->siguientes(), fn (EstadoEnvio $e) => $e !== EstadoEnvio::Entregado && Gate::allows('cambiarEstado', [$envio, $e])),
            )),
            'pagar' => $pendiente && Gate::allows('pagar', $envio),
            'cobrar' => $pendiente && $request->user()->can('finanzas.registrar_pagos'),
            'entregar' => $envio->estado === EstadoEnvio::EnRuta && Gate::allows('entregar', $envio),
            'ubicar' => Gate::allows('ubicar', $envio),
            'repartidores' => Gate::allows('asignar', $envio) ? $this->repartidores() : null,
        ]]);
    }

    public function imagen(Envio $envio): StreamedResponse
    {
        Gate::authorize('view', $envio);
        abort_unless($envio->imagen && Storage::disk('local')->exists($envio->imagen), 404);

        return Storage::disk('local')->response($envio->imagen);
    }

    /** @return list<array{id: int, nombre: string}> */
    private function repartidores(): array
    {
        return array_values(User::query()->where('rol_id', Rol::Repartidor)->where('estado', EstadoCuenta::Activo)
            ->whereHas('repartidor', fn ($q) => $q->where('estado', EstadoCuenta::Activo))
            ->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'nombre' => $u->name])->all());
    }
}
