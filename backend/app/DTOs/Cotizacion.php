<?php

namespace App\DTOs;

final readonly class Cotizacion
{
    public function __construct(public int $centavos, public ?float $distanciaKm) {}
}
