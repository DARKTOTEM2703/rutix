<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $roles = array_values(array_filter([
            $request->user()->can('clientes.ver') ? Rol::Cliente : null,
            $request->user()->can('repartidores.ver') ? Rol::Repartidor : null,
        ]));
        abort_if($roles === [], 403);

        return UsuarioResource::collection(User::query()->with('repartidor')->whereIn('rol_id', $roles)
            ->orderBy('name')->orderBy('id')->paginate(20));
    }

    public function estado(Request $request, User $usuario): Response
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

        return response()->noContent();
    }
}
