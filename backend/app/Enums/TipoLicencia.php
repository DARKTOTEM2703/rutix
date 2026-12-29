<?php

namespace App\Enums;

enum TipoLicencia: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case E = 'E';
    case FederalE = 'Federal E';

    public function permitePesados(): bool
    {
        return $this === self::E || $this === self::FederalE;
    }
}
