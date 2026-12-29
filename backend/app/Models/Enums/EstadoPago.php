<?php

namespace App\Models\Enums;

enum EstadoPago: string
{
    case Pendiente = 'pendiente';
    case Pagado = 'pagado';
}
