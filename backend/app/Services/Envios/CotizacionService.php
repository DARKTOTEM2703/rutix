<?php

namespace App\Services\Envios;

use App\Contracts\CalculadorDistancia;
use App\DTOs\Cotizacion;
use App\Enums\TipoPaquete;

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
        /** @var array{base: int, por_km: int, por_kg: int, por_kg_sin_distancia: int, seguro: float, recargo_urgente: float, factor_paquete: array<string, float>} $t */
        $t = config('envios.tarifas');
        $km = $this->distancias->kilometros($origen, $destino);
        $porKg = $km === null ? $t['por_kg_sin_distancia'] : $t['por_kg'];

        $pesos = $t['base'] + ($km ?? 0) * $t['por_km'] + $pesoKg * $porKg * $t['factor_paquete'][$tipo->value];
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
