<?php

namespace App\Enums;

enum EstadoCuenta: string
{
    case Activo = 'activo';
    case Pendiente = 'pendiente';
    case Suspendido = 'suspendido';
    case Eliminado = 'eliminado';
}
