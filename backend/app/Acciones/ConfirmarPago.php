<?php

namespace App\Acciones;

use App\Enums\EstadoPago;
use App\Models\Envio;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Idempotente: Stripe puede entregar el mismo evento varias veces. */
class ConfirmarPago
{
    public function __invoke(string $sesion, int $montoCentavos, string $moneda): bool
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
}
