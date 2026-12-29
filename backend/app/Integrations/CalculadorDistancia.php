<?php

namespace App\Integrations;

interface CalculadorDistancia
{
    /** Kilómetros por carretera, o null si no se pudo calcular. */
    public function kilometros(string $origen, string $destino): ?float;
}
