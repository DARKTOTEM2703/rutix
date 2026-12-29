<?php

namespace App\Servicios;

final readonly class Cotizacion
{
    public function __construct(public int $centavos, public ?float $distanciaKm) {}
}
