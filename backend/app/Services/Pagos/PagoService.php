<?php

namespace App\Services\Pagos;

use App\Contracts\PasarelaPago;
use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Exceptions\ReglaDeNegocio;
use App\Models\Envio;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Pago en línea, confirmación desde la pasarela y cobro manual. */
class PagoService
{
    public function __construct(private readonly PasarelaPago $pasarela) {}

    public function iniciar(Envio $envio): string
    {
        if ($envio->estado_pago === EstadoPago::Pagado) {
            throw new ReglaDeNegocio('Este envío ya está pagado.');
        }
        if ($envio->estado === EstadoEnvio::Cancelado) {
            throw new ReglaDeNegocio('No se puede pagar un envío cancelado.');
        }

        $sesion = $this->pasarela->crearSesion($envio);
        $envio->pagos()->create([
            'sesion_externa' => $sesion['id'],
            'monto_centavos' => $envio->costo_centavos,
            'moneda' => 'mxn',
        ]);

        return $sesion['url'];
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

            $pago = new Pago(['sesion_externa' => 'manual-'.Str::uuid(), 'monto_centavos' => $actual->costo_centavos,
                'moneda' => 'mxn', 'metodo' => $metodo, 'referencia' => $referencia]);
            $pago->forceFill(['envio_id' => $actual->id, 'estado' => EstadoPago::Pagado, 'pagado_en' => now(), 'registrado_por' => $actor->id])->save();
            $actual->forceFill(['estado_pago' => EstadoPago::Pagado, 'pagado_en' => now()])->save();
            $actual->registrarEvento($actor, "Pago registrado ({$metodo})");
        });
    }
}
