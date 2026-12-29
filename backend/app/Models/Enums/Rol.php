<?php

namespace App\Models\Enums;

/**
 * Los identificadores coinciden con la tabla `roles` del sistema anterior.
 */
enum Rol: int
{
    case Administrador = 1;
    case Cliente = 2;
    case Repartidor = 3;
    case Bodeguista = 4;
    case Soporte = 5;
    case Supervisor = 6;
    case Contador = 7;
    case SuperAdmin = 8;

    public function etiqueta(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrador',
            default => $this->name,
        };
    }
}
