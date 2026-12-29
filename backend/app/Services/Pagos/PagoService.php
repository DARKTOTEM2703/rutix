<?php

namespace App\Services\Pagos;

use App\Models\Enums\EstadoEnvio;
use App\Models\Enums\EstadoPago;
use App\Models\Envio;
use App\Models\Pago;
use App\Models\User;
use App\Services\ReglaDeNegocio;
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
            $pago = Pago::query()->where('sesion_externa', $sesion)->lockForUpdate()->first();

            if (! $pago) {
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
            $envio = Envio::query()->lockForUpdate()->findOrFail($pago->envio_id);

            if ($envio->estado_pago === EstadoPago::Pagado) {
                Log::critical('Envío pagado dos veces; requiere reembolso', ['pago' => $pago->id]);

                return true;
            }

            $envio->forceFill(['estado_pago' => EstadoPago::Pagado, 'pagado_en' => now()])->save();
            $envio->registrarEvento(null, 'Pago recibido');

            return true;
        });
    }

    /** Cobro en efectivo o transferencia, siempre por el costo completo. */
    public function registrarManual(Envio $envio, User $actor, string $metodo, ?string $referencia): void
    {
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
