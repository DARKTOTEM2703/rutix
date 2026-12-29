<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\CambiarEstadoCuentaRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Enums\EstadoCuenta;
use App\Models\Enums\Rol;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $roles = array_values(array_filter([
            $request->user()->can('clientes.ver') ? Rol::Cliente : null,
            $request->user()->can('repartidores.ver') ? Rol::Repartidor : null,
        ]));
        abort_if($roles === [], 403);

        return UsuarioResource::collection($this->usuarios->listar($roles));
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

        $this->usuarios->cambiarEstado($usuario, $estado);

        return response()->noContent();
    }
}
