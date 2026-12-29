<?php

namespace App\Acciones;

use App\Enums\EstadoEnvio;
use App\Excepciones\ReglaDeNegocio;
use App\Models\Envio;
use App\Models\User;
use App\Notifications\EnvioActualizado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EntregarEnvio
{
    public function __invoke(Envio $envio, string $pin, User $actor): void
    {
        // El error se devuelve, no se lanza, dentro de la transacción: así el
        // intento fallido queda guardado en lugar de revertirse.
        $error = DB::transaction(function () use ($envio, $pin, $actor): ?string {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if ($actual->estado !== EstadoEnvio::EnRuta || ! $actual->pin_hash) {
                return 'El envío no está en ruta de entrega.';
            }
            if ($actual->pin_intentos >= config('envios.pin_intentos_maximos')) {
                return 'PIN bloqueado por demasiados intentos. Registra un intento fallido y vuelve a salir a ruta para generar otro.';
            }
            if (! Hash::check($pin, $actual->pin_hash)) {
                $actual->increment('pin_intentos');

                return 'PIN incorrecto.';
            }

            $actual->forceFill(['estado' => EstadoEnvio::Entregado, 'pin_hash' => null])->save();
            $actual->registrarEvento($actor, 'Entregado con PIN');
            $actual->cliente?->notify(new EnvioActualizado($actual->numero_rastreo, EstadoEnvio::Entregado));

            return null;
        });

        if ($error !== null) {
            throw new ReglaDeNegocio($error);
        }
    }
}
