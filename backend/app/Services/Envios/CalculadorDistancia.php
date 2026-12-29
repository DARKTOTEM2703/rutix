<?php

namespace App\Services\Envios;

interface CalculadorDistancia
{
    /** Kilómetros por carretera, o null si no se pudo calcular. */
    public function kilometros(string $origen, string $destino): ?float;
}
