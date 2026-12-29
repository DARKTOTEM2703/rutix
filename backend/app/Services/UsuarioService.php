<?php

namespace App\Services;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Administración de cuentas de clientes y repartidores. */
class UsuarioService
{
    public function __construct(private readonly ExpedienteService $expedientes) {}

    /**
     * @param  list<Rol>  $roles
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(array $roles): LengthAwarePaginator
    {
        return User::query()->with('repartidor')->whereIn('rol_id', $roles)
            ->orderBy('name')->orderBy('id')->paginate(20);
    }

    public function cambiarEstado(User $usuario, EstadoCuenta $estado, User $actor): void
    {
        DB::transaction(function () use ($usuario, $estado, $actor) {
            if ($estado === EstadoCuenta::Activo && $usuario->repartidor) {
                $this->expedientes->aprobar($usuario->repartidor, $actor);
            }
            $usuario->forceFill(['estado' => $estado])->save();
            $usuario->repartidor?->forceFill(['estado' => $estado])->save();
        });
    }

    /** @return list<array{id: int, nombre: string}> */
    public function repartidoresActivos(): array
    {
        return array_values(User::query()->where('rol_id', Rol::Repartidor)->where('estado', EstadoCuenta::Activo)
            ->whereHas('repartidor', fn ($q) => $q->where('estado', EstadoCuenta::Activo))
            ->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'nombre' => $u->name])->all());
    }
}
