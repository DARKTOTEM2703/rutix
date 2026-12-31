<?php

namespace App\Policies;

use App\Enums\EstadoEnvio;
use App\Models\Envio;
use App\Models\User;

class EnvioPolicy
{
    /** Debe coincidir con Envio::scopeVisiblesPara. */
    public function view(User $user, Envio $envio): bool
    {
        return $user->can('envios.ver_todos')
            || $user->can('bodega.inventario')
            || $envio->cliente_id === $user->id
            || $this->esSuRepartidor($user, $envio);
    }

    public function create(User $user): bool
    {
        return $user->can('envios.crear');
    }

    public function pagar(User $user, Envio $envio): bool
    {
        return $envio->cliente_id === $user->id;
    }

    public function asignar(User $user, Envio $envio): bool
    {
        return $user->can('envios.asignar_repartidor');
    }

    public function cambiarEstado(User $user, Envio $envio, EstadoEnvio $destino): bool
    {
        if (! $user->can('envios.cambiar_estado')) {
            return false;
        }
        if ($user->can('envios.ver_todos')) {
            return true;
        }

        return match ($destino) {
            EstadoEnvio::RecibidoBodega => $user->can('bodega.recibir_paquetes'),
            EstadoEnvio::CargadoCamion => $user->can('bodega.cargar_camion'),
            EstadoEnvio::EnTransito, EstadoEnvio::EnRuta, EstadoEnvio::IntentoFallido => $this->esSuRepartidor($user, $envio),
            default => false,
        };
    }

    public function entregar(User $user, Envio $envio): bool
    {
        return $this->esSuRepartidor($user, $envio);
    }

    public function reenviarPin(User $user, Envio $envio): bool
    {
        return $this->esSuRepartidor($user, $envio) || ($user->can('envios.cambiar_estado') && $user->can('envios.ver_todos'));
    }

    public function ubicar(User $user, Envio $envio): bool
    {
        return $this->esSuRepartidor($user, $envio)
            && in_array($envio->estado, [EstadoEnvio::EnTransito, EstadoEnvio::EnRuta], true);
    }

    private function esSuRepartidor(User $user, Envio $envio): bool
    {
        return $envio->repartidor_id === $user->id && $user->esRepartidorActivo();
    }
}
