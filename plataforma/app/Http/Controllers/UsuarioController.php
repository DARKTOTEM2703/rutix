<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($this->rolesVisibles($request->user()) !== [], 403);

        return view('usuarios.index', [
            'usuarios' => User::query()->with('repartidor')
                ->whereIn('rol_id', $this->rolesVisibles($request->user()))
                ->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function estado(Request $request, User $usuario): RedirectResponse
    {
        $estado = EstadoCuenta::from($request->validate([
            'estado' => ['required', Rule::in([EstadoCuenta::Activo->value, EstadoCuenta::Suspendido->value])],
        ])['estado']);

        // Solo se administran clientes y repartidores: nadie puede tocar cuentas internas desde aquí.
        Gate::authorize(match ($usuario->rol_id) {
            Rol::Cliente => 'clientes.activar',
            Rol::Repartidor => $estado === EstadoCuenta::Activo ? 'repartidores.aprobar' : 'repartidores.suspender',
            default => abort(403),
        });

        DB::transaction(function () use ($usuario, $estado) {
            $usuario->forceFill(['estado' => $estado])->save();
            $usuario->repartidor?->forceFill(['estado' => $estado])->save();
        });

        return back()->with('ok', 'Cuenta actualizada.');
    }

    /** @return list<Rol> */
    private function rolesVisibles(User $user): array
    {
        return array_values(array_filter([
            $user->can('clientes.ver') ? Rol::Cliente : null,
            $user->can('repartidores.ver') ? Rol::Repartidor : null,
        ]));
    }
}
