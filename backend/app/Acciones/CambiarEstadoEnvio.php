<?php

namespace App\Acciones;

use App\Enums\EstadoEnvio;
use App\Excepciones\ReglaDeNegocio;
use App\Models\Envio;
use App\Models\User;
use App\Notifications\EnvioActualizado;
use App\Notifications\PinDeEntrega;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class CambiarEstadoEnvio
{
    public function __invoke(Envio $envio, EstadoEnvio $destino, User $actor, ?string $nota = null): Envio
    {
        if ($destino === EstadoEnvio::Entregado) {
            throw new ReglaDeNegocio('La entrega solo se confirma con el PIN del destinatario.');
        }

        return DB::transaction(function () use ($envio, $destino, $actor, $nota) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if (! $actual->estado->puedePasarA($destino)) {
                throw new ReglaDeNegocio("No se puede pasar de «{$actual->estado->etiqueta()}» a «{$destino->etiqueta()}».");
            }

            $pin = null;
            $cambios = ['estado' => $destino];

            if ($destino === EstadoEnvio::EnRuta) {
                if (! $actual->repartidor_id) {
                    throw new ReglaDeNegocio('Asigna un repartidor antes de iniciar la ruta.');
                }
                $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $cambios += ['pin_hash' => Hash::make($pin), 'pin_intentos' => 0];
            }

            $actual->forceFill($cambios)->save();
            $actual->registrarEvento($actor, $nota);
            $actual->cliente?->notify(new EnvioActualizado($actual->numero_rastreo, $destino));

            if ($pin !== null) {
                Notification::route('mail', $actual->contacto_email)->notify(new PinDeEntrega($actual->numero_rastreo, $pin));
            }

            return $actual;
        });
    }
}
