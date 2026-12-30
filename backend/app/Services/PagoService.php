<?php

namespace App\Services;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Integrations\PasarelaPago;
use App\Models\Envio;
use App\Models\Movimiento;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Pago en línea, confirmación desde la pasarela y cobro manual. */
class PagoService
{
    public function __construct(private readonly PasarelaPago $pasarela) {}

    /** Reutiliza la sesión que siga abierta: dos sesiones activas permitirían pagar dos veces. */
    public function iniciar(Envio $envio): string
    {
        $this->conciliar($envio);

        // El bloqueo evita que dos clics simultáneos creen una sesión cada uno.
        return DB::transaction(function () use ($envio) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if ($actual->estado_pago === EstadoPago::Pagado) {
                throw new ReglaDeNegocio('Este envío ya está pagado.');
            }
            if ($actual->estado === EstadoEnvio::Cancelado) {
                throw new ReglaDeNegocio('No se puede pagar un envío cancelado.');
            }

            $abiertas = $this->sesionesAbiertas($actual);
            if ($abiertas !== []) {
                return reset($abiertas);
            }

            $sesion = $this->pasarela->crearSesion($actual);
            $actual->pagos()->create([
                'sesion_externa' => $sesion['id'],
                'monto_centavos' => $actual->costo_centavos,
                'moneda' => 'mxn',
            ]);

            return $sesion['url'];
        });
    }

    /** Idempotente: Stripe puede entregar el mismo evento varias veces. */
    public function confirmar(string $sesion, int $montoCentavos, string $moneda): bool
    {
        return DB::transaction(function () use ($sesion, $montoCentavos, $moneda) {
            // Siempre se bloquea primero el envío, como en el resto de las operaciones: evita interbloqueos.
            $envioId = Pago::query()->where('sesion_externa', $sesion)->value('envio_id');
            $envio = $envioId ? Envio::query()->lockForUpdate()->findOrFail($envioId) : null;
            $pago = Pago::query()->where('sesion_externa', $sesion)->lockForUpdate()->first();

            if (! $pago || ! $envio) {
                Log::critical('Pago confirmado sin registro local', ['sesion' => $sesion]);

                return false;
            }
            if ($pago->estado === EstadoPago::Pagado) {
                return true;
            }
            if ($pago->monto_centavos !== $montoCentavos || strtolower($moneda) !== $pago->moneda) {
                Log::critical('El monto pagado no coincide', ['pago' => $pago->id]);

                return false;
            }

            $pago->forceFill(['estado' => EstadoPago::Pagado, 'pagado_en' => now()])->save();

            if ($envio->estado_pago !== EstadoPago::Pendiente) {
                Log::critical('Envío pagado dos veces; requiere reembolso', ['pago' => $pago->id]);

                return true;
            }

            $cancelado = $envio->estado === EstadoEnvio::Cancelado;
            $envio->forceFill(['estado_pago' => $cancelado ? EstadoPago::PorReembolsar : EstadoPago::Pagado, 'pagado_en' => now()])->save();
            $envio->registrarEvento(null, $cancelado ? 'Pago recibido después de cancelar: falta reembolsarlo' : 'Pago recibido');

            return true;
        });
    }

    /**
     * Pregunta a la pasarela por los pagos sin confirmar. Así un aviso perdido no deja atorado el envío.
     * Va fuera de la transacción de quien llama: lo cobrado se guarda aunque después se rechace la operación.
     */
    public function conciliar(Envio $envio): void
    {
        $pendientes = $envio->pagos()->where('estado', EstadoPago::Pendiente)->latest('id')->pluck('sesion_externa');
        foreach ($envio->estado_pago === EstadoPago::Pendiente ? $pendientes : [] as $id) {
            $pago = $this->pasarela->consultarSesion($id)['pago'] ?? null;
            if ($pago) {
                $this->confirmar($id, $pago['centavos'], $pago['moneda']);
            }
        }
    }

    /** El dinero se devuelve en Stripe o en caja; aquí queda registrado como egreso. */
    public function registrarReembolso(Envio $envio, User $actor, string $referencia): void
    {
        DB::transaction(function () use ($envio, $actor, $referencia) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);
            if ($actual->estado_pago !== EstadoPago::PorReembolsar) {
                throw new ReglaDeNegocio('Este envío no tiene un reembolso pendiente.');
            }

            $movimiento = new Movimiento(['tipo' => 'egreso', 'concepto' => "Reembolso {$actual->numero_rastreo} ({$referencia})", 'categoria' => 'Reembolsos',
                'monto_centavos' => $actual->costo_centavos, 'fecha' => now('America/Mexico_City')->toDateString()]);
            $movimiento->forceFill(['user_id' => $actor->id])->save();
            $actual->forceFill(['estado_pago' => EstadoPago::Reembolsado])->save();
            $actual->registrarEvento($actor, 'Reembolso registrado');
        });
    }

    /** Cobro en efectivo o transferencia, siempre por el costo completo. */
    public function registrarManual(Envio $envio, User $actor, string $metodo, ?string $referencia): void
    {
        $this->conciliar($envio);

        DB::transaction(function () use ($envio, $actor, $metodo, $referencia) {
            $actual = Envio::query()->lockForUpdate()->findOrFail($envio->id);

            if ($actual->estado_pago === EstadoPago::Pagado) {
                throw new ReglaDeNegocio('Este envío ya está pagado.');
            }
            if ($actual->estado === EstadoEnvio::Cancelado) {
                throw new ReglaDeNegocio('No se puede cobrar un envío cancelado.');
            }
            $this->cerrarPagoEnLinea($actual);

            $pago = new Pago(['sesion_externa' => 'manual-'.Str::uuid(), 'monto_centavos' => $actual->costo_centavos,
                'moneda' => 'mxn', 'metodo' => $metodo, 'referencia' => $referencia]);
            $pago->forceFill(['envio_id' => $actual->id, 'estado' => EstadoPago::Pagado, 'pagado_en' => now(), 'registrado_por' => $actor->id])->save();
            $actual->forceFill(['estado_pago' => EstadoPago::Pagado, 'pagado_en' => now()])->save();
            $actual->registrarEvento($actor, "Pago registrado ({$metodo})");
        });
    }

    /**
     * Si el cliente dejó abierta la página de pago, ya no podrá usarla.
     * Debe llamarse con el envío bloqueado, para que no se abra otra sesión mientras tanto.
     *
     * @throws ReglaDeNegocio si ya se pagó y falta confirmarlo, o si la pasarela no responde
     */
    public function cerrarPagoEnLinea(Envio $envio): void
    {
        foreach (array_keys($this->sesionesAbiertas($envio)) as $sesion) {
            $this->pasarela->cerrarSesion($sesion);
        }
    }

    /**
     * Sesiones que todavía se pueden pagar, de la más reciente a la más antigua.
     *
     * @return array<string, string> URL de pago por identificador de sesión
     *
     * @throws ReglaDeNegocio si alguna ya se pagó y solo falta el aviso de la pasarela
     */
    private function sesionesAbiertas(Envio $envio): array
    {
        $abiertas = [];
        foreach ($envio->pagos()->where('estado', EstadoPago::Pendiente)->latest('id')->pluck('sesion_externa') as $id) {
            $sesion = $this->pasarela->consultarSesion($id);
            if ($sesion['estado'] === 'completada') {
                throw new ReglaDeNegocio('Ya hay un pago en línea de este envío y se está confirmando.');
            }
            if ($sesion['estado'] === 'abierta') {
                $abiertas[$id] = (string) $sesion['url'];
            }
        }

        return $abiertas;
    }
}
