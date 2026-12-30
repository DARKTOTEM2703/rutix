<?php

namespace App\Enums;

enum EstadoPago: string
{
    case Pendiente = 'pendiente';
    case Pagado = 'pagado';
    case PorReembolsar = 'por_reembolsar';
    case Reembolsado = 'reembolsado';
}
