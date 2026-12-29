<?php

namespace App\Http\Controllers;

use App\Acciones\AsignarRepartidor;
use App\Acciones\CambiarEstadoEnvio;
use App\Acciones\EntregarEnvio;
use App\Acciones\IniciarPago;
use App\Enums\EstadoEnvio;
use App\Models\Envio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OperacionEnvioController extends Controller
{
    public function pagar(Envio $envio, IniciarPago $iniciar): RedirectResponse
    {
        Gate::authorize('pagar', $envio);

        return redirect()->away($iniciar($envio));
    }

    public function estado(Request $request, Envio $envio, CambiarEstadoEnvio $cambiar): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoEnvio::class)],
            'nota' => ['nullable', 'string', 'max:500'],
        ]);
        $destino = EstadoEnvio::from($datos['estado']);
        Gate::authorize('cambiarEstado', [$envio, $destino]);
        $cambiar($envio, $destino, $request->user(), $datos['nota'] ?? null);

        return back()->with('ok', 'Estado actualizado.');
    }

    public function asignar(Request $request, Envio $envio, AsignarRepartidor $asignar): RedirectResponse
    {
        Gate::authorize('asignar', $envio);
        $datos = $request->validate(['repartidor_id' => ['required', 'integer', 'exists:users,id']]);
        $asignar($envio, User::query()->findOrFail($datos['repartidor_id']), $request->user());

        return back()->with('ok', 'Repartidor asignado.');
    }

    public function entregar(Request $request, Envio $envio, EntregarEnvio $entregar): RedirectResponse
    {
        Gate::authorize('entregar', $envio);
        $datos = $request->validate(['pin' => ['required', 'digits:6']]);
        $entregar($envio, $datos['pin'], $request->user());

        return back()->with('ok', 'Entrega confirmada.');
    }

    public function ubicar(Request $request, Envio $envio): Response
    {
        Gate::authorize('ubicar', $envio);
        $datos = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $envio->forceFill($datos)->save();

        return response()->noContent();
    }
}
