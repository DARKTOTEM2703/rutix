<?php

namespace App\Acciones;

use App\Enums\EstadoEnvio;
use App\Excepciones\ReglaDeNegocio;
use App\Models\Envio;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AsignarRepartidor
{
    public function __invoke(Envio $envio, User $repartidor, User $actor): void
    {
        if (! $repartidor->esRepartidorActivo()) {
            throw new ReglaDeNegocio('El repartidor no está activo.');
        }

        DB::transaction(function () use ($envio, $repartidor, $actor) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if (in_array($actual->estado, [EstadoEnvio::EnRuta, EstadoEnvio::Entregado, EstadoEnvio::Cancelado], true)) {
                throw new ReglaDeNegocio('Este envío ya no admite cambio de repartidor.');
            }

            $actual->forceFill(['repartidor_id' => $repartidor->id, 'asignado_en' => now()])->save();
            $actual->registrarEvento($actor, 'Repartidor asignado');
        });
    }
}
