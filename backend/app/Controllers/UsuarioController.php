<?php

namespace App\Controllers;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use App\Requests\CambiarEstadoCuentaRequest;
use App\Requests\FiltrarUsuariosRequest;
use App\Resources\UsuarioResource;
use App\Services\UsuarioService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(FiltrarUsuariosRequest $request): AnonymousResourceCollection
    {
        $roles = array_values(array_filter([
            $request->user()->can('clientes.ver') ? Rol::Cliente : null,
            $request->user()->can('repartidores.ver') ? Rol::Repartidor : null,
        ]));
        abort_if($roles === [], 403);

        return UsuarioResource::collection($this->usuarios->listar($roles, $request->validated()));
    }

    public function estado(CambiarEstadoCuentaRequest $request, User $usuario): Response
    {
        $estado = EstadoCuenta::from($request->validated('estado'));

        // Solo se administran clientes y repartidores: nadie puede tocar cuentas internas desde aquí.
        Gate::authorize(match ($usuario->rol_id) {
            Rol::Cliente => 'clientes.activar',
            Rol::Repartidor => $estado === EstadoCuenta::Activo ? 'repartidores.aprobar' : 'repartidores.suspender',
            default => abort(403),
        });

        $this->usuarios->cambiarEstado($usuario, $estado, $request->user(), $request->validated('expediente'));

        return response()->noContent();
    }
}
