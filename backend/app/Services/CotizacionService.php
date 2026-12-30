<?php

namespace App\Services;

use App\Enums\TipoPaquete;
use App\Integrations\CalculadorDistancia;

/** Única fuente del precio. El cliente nunca envía el costo. */
class CotizacionService
{
    public function __construct(private readonly CalculadorDistancia $distancias) {}

    public function cotizar(
        string $origen,
        string $destino,
        TipoPaquete $tipo,
        float $pesoKg,
        int $valorDeclaradoCentavos = 0,
        bool $asegurado = false,
        bool $urgente = false,
    ): Cotizacion {
        /** @var array{base: int, por_km: int, por_kg: int, seguro: float, recargo_urgente: float, factor_paquete: array<string, float>} $t */
        $t = config('envios.tarifas');
        $km = $this->distancias->kilometros($origen, $destino);
        if ($km === null) {
            // Sin kilómetros el precio saldría muy por debajo del real.
            throw new ReglaDeNegocio('No pudimos calcular la distancia. Revisa que ambas direcciones tengan calle, número, colonia, código postal y ciudad, o intenta más tarde.');
        }

        $pesos = $t['base'] + $km * $t['por_km'] + $pesoKg * $t['por_kg'] * $t['factor_paquete'][$tipo->value];
        $centavos = $pesos * 100;

        if ($asegurado) {
            $centavos += $valorDeclaradoCentavos * $t['seguro'];
        }
        if ($urgente) {
            $centavos *= $t['recargo_urgente'];
        }

        return new Cotizacion((int) round($centavos), $km);
    }
}
