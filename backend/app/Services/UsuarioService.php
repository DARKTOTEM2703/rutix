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
     * @param  array{buscar?: string|null, estado?: string|null}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(array $roles, array $filtros = []): LengthAwarePaginator
    {
        return User::query()->with('repartidor')->whereIn('rol_id', $roles)
            ->when($filtros['buscar'] ?? null, function ($q, $texto) {
                $patron = '%'.addcslashes($texto, '%_\\').'%';
                $q->where(fn ($w) => $w->whereLike('name', $patron)->orWhereLike('email', $patron)
                    ->orWhereHas('repartidor', fn ($r) => $r->whereLike('telefono', $patron)->orWhereLike('placa', $patron)));
            })
            // En un repartidor manda el estado de su perfil, igual que en UsuarioResource.
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where(fn ($w) => $w
                ->whereHas('repartidor', fn ($r) => $r->where('estado', $estado))
                ->orWhere(fn ($s) => $s->whereDoesntHave('repartidor')->where('estado', $estado))))
            ->orderBy('name')->orderBy('id')->paginate(20);
    }

    public function cambiarEstado(User $usuario, EstadoCuenta $estado, User $actor, ?string $expedienteRevisado = null): void
    {
        DB::transaction(function () use ($usuario, $estado, $actor, $expedienteRevisado) {
            if ($estado === EstadoCuenta::Activo && $usuario->repartidor) {
                $this->expedientes->aprobar($usuario, $actor, $expedienteRevisado);
            }
            $usuario->forceFill(['estado' => $estado])->save();
            $usuario->repartidor?->forceFill(['estado' => $estado])->save();
        });
    }

    /** Para el primer administrador de una instalación; no hay pantalla que lo permita. */
    public function nombrarAdministrador(string $correo): bool
    {
        $usuario = User::query()->where('email', mb_strtolower($correo))->first();

        return (bool) $usuario?->forceFill(['rol_id' => Rol::Administrador, 'estado' => EstadoCuenta::Activo, 'email_verified_at' => $usuario->email_verified_at ?? now()])->save();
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
