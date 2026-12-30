<?php

namespace App\Services;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Models\Envio;
use App\Models\User;
use App\Notifications\EnvioActualizado;
use App\Notifications\PinDeEntrega;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Operación de un envío ya creado: asignación, estados, ubicación y entrega. */
class OperacionEnvioService
{
    public function __construct(private readonly PagoService $pagos) {}

    public function asignarRepartidor(Envio $envio, int $repartidorId, User $actor): void
    {
        $repartidor = User::query()->findOrFail($repartidorId);
        if (! $repartidor->esRepartidorActivo()) {
            throw new ReglaDeNegocio('El repartidor no está activo.');
        }
        if ($repartidor->repartidor?->expediente?->licenciaVencida()) {
            throw new ReglaDeNegocio('La licencia del repartidor está vencida.');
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

    public function cambiarEstado(Envio $envio, EstadoEnvio $destino, User $actor, ?string $nota = null): Envio
    {
        if ($destino === EstadoEnvio::Entregado) {
            throw new ReglaDeNegocio('La entrega solo se confirma con el PIN del destinatario.');
        }

        if ($destino === EstadoEnvio::Cancelado) {
            $this->pagos->conciliar($envio);
        }

        return DB::transaction(function () use ($envio, $destino, $actor, $nota) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if (! $actual->estado->puedePasarA($destino)) {
                throw new ReglaDeNegocio("No se puede pasar de «{$actual->estado->etiqueta()}» a «{$destino->etiqueta()}».");
            }

            // Un envío cancelado no debe poder pagarse.
            if ($destino === EstadoEnvio::Cancelado && $actual->estado_pago === EstadoPago::Pendiente) {
                $this->pagos->cerrarPagoEnLinea($actual);
            }

            $pin = null;
            $cambios = ['estado' => $destino];
            if ($destino === EstadoEnvio::Cancelado && $actual->estado_pago === EstadoPago::Pagado) {
                $cambios['estado_pago'] = EstadoPago::PorReembolsar;
            }

            if ($destino === EstadoEnvio::EnRuta) {
                if (! $actual->repartidor_id) {
                    throw new ReglaDeNegocio('Asigna un repartidor antes de iniciar la ruta.');
                }
                // Cada salida da intentos nuevos de PIN y manda otro correo: sin tope se podría abusar.
                $hoy = now('America/Mexico_City')->startOfDay()->utc();
                if ($actual->eventos()->where('estado', $destino)->where('created_at', '>=', $hoy)->count() >= config('envios.salidas_a_ruta_por_dia')) {
                    throw new ReglaDeNegocio('Este envío ya salió a ruta el máximo de veces por hoy.');
                }
                $pin = $this->nuevoPin();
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

    /** Genera otro PIN sin dar intentos nuevos. Si el correo falla, el anterior sigue sirviendo. */
    public function reenviarPin(Envio $envio, User $actor): void
    {
        DB::transaction(function () use ($envio, $actor) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);
            if ($actual->estado !== EstadoEnvio::EnRuta) {
                throw new ReglaDeNegocio('El envío no está en ruta de entrega.');
            }

            $pin = $this->nuevoPin();
            $actual->forceFill(['pin_hash' => Hash::make($pin)])->save();
            // Sin evento de estado: contaría como otra salida a ruta.
            Log::info('PIN reenviado', ['envio' => $actual->id, 'usuario' => $actor->id]);

            try {
                Notification::route('mail', $actual->contacto_email)->notifyNow(new PinDeEntrega($actual->numero_rastreo, $pin));
            } catch (Throwable $e) {
                report($e);
                throw new ReglaDeNegocio('No se pudo enviar el correo. Intenta de nuevo en un momento.');
            }
        });
    }

    private function nuevoPin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function entregar(Envio $envio, string $pin, User $actor): void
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

    /** @param array{lat: mixed, lng: mixed} $coordenadas */
    public function ubicar(Envio $envio, array $coordenadas): void
    {
        $envio->forceFill($coordenadas)->save();
    }
}
