<?php

namespace App\Http\Controllers;

use App\Acciones\CrearEnvio;
use App\Enums\EstadoCuenta;
use App\Enums\EstadoEnvio;
use App\Enums\Rol;
use App\Enums\TipoPaquete;
use App\Http\Requests\GuardarEnvioRequest;
use App\Models\Envio;
use App\Models\User;
use App\Servicios\Cotizador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnvioController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoEnvio::class)],
            'buscar' => ['nullable', 'string', 'max:50'],
        ]);

        $envios = Envio::query()
            ->visiblesPara($request->user())
            ->with('repartidor:id,name')
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['buscar'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('numero_rastreo', strtoupper($t))
                ->orWhereLike('contacto_nombre', '%'.addcslashes($t, '%_\\').'%')))
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('envios.index', ['envios' => $envios, 'estados' => EstadoEnvio::cases()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Envio::class);

        return view('envios.create', ['tipos' => TipoPaquete::cases()]);
    }

    public function cotizar(GuardarEnvioRequest $request, Cotizador $cotizador): RedirectResponse
    {
        $d = $request->datos();
        $cotizacion = $cotizador->cotizar(
            $d['origen'], $d['destino'], TipoPaquete::from($d['tipo_paquete']), (float) $d['peso_kg'],
            $d['valor_declarado_centavos'], $d['asegurado'], $d['urgente'],
        );

        return redirect()->route('envios.create')->withInput($request->except('imagen'))
            ->with('cotizacion', '$'.number_format($cotizacion->centavos / 100, 2).' MXN'
                .($cotizacion->distanciaKm === null ? ' (tarifa sin distancia)' : " ({$cotizacion->distanciaKm} km)"));
    }

    public function store(GuardarEnvioRequest $request, CrearEnvio $crear): RedirectResponse
    {
        $envio = $crear($request->user(), $request->datos(), $request->file('imagen'));

        return redirect()->route('envios.show', $envio)->with('ok', 'Envío registrado.');
    }

    public function show(Request $request, Envio $envio): View
    {
        Gate::authorize('view', $envio);
        $envio->load(['eventos.usuario:id,name', 'repartidor:id,name']);

        $destinos = array_filter(
            $envio->estado->siguientes(),
            fn (EstadoEnvio $e) => $e !== EstadoEnvio::Entregado && Gate::allows('cambiarEstado', [$envio, $e]),
        );
        $repartidores = Gate::allows('asignar', $envio)
            ? User::query()->where('rol_id', Rol::Repartidor)->where('estado', EstadoCuenta::Activo)
                ->whereHas('repartidor', fn ($q) => $q->where('estado', EstadoCuenta::Activo))
                ->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('envios.show', compact('envio', 'destinos', 'repartidores'));
    }

    public function imagen(Envio $envio): StreamedResponse
    {
        Gate::authorize('view', $envio);
        abort_unless($envio->imagen && Storage::disk('local')->exists($envio->imagen), 404);

        return Storage::disk('local')->response($envio->imagen);
    }
}
