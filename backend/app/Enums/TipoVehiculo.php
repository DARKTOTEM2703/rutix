<?php

namespace App\Enums;

enum TipoVehiculo: string
{
    case Moto = 'moto';
    case Automovil = 'automovil';
    case Camioneta = 'camioneta';
    case Camion5 = 'camion_5t';
    case Torton = 'torton';
    case Trailer = 'trailer_48';
    case Refrigerado = 'refrigerado';
    case Plataforma = 'plataforma';

    /** Los pesados exigen 21 años, licencia E y 2 años de experiencia, como en el sistema anterior. */
    public function esPesado(): bool
    {
        return ! in_array($this, [self::Moto, self::Automovil, self::Camioneta], true);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Moto => 'Moto',
            self::Automovil => 'Automóvil',
            self::Camioneta => 'Camioneta 3.5 toneladas',
            self::Camion5 => 'Camión 5 toneladas',
            self::Torton => 'Camión Torton',
            self::Trailer => 'Tráiler 48 pies',
            self::Refrigerado => 'Camión refrigerado',
            self::Plataforma => 'Plataforma',
        };
    }
}
