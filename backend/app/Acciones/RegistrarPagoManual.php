<?php

namespace App\Acciones;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Excepciones\ReglaDeNegocio;
use App\Models\Envio;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cobro en efectivo o transferencia, siempre por el costo completo. */
class RegistrarPagoManual
{
    public function __invoke(Envio $envio, User $actor, string $metodo, ?string $referencia): void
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
