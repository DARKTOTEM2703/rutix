<?php

namespace App\Models\Enums;

enum TipoPaquete: string
{
    case Documento = 'documento';
    case Pequeno = 'paquete_pequeno';
    case Mediano = 'paquete_mediano';
    case Grande = 'paquete_grande';
    case Voluminosa = 'carga_voluminosa';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Documento => 'Documento',
            self::Pequeno => 'Paquete pequeño',
            self::Mediano => 'Paquete mediano',
            self::Grande => 'Paquete grande',
            self::Voluminosa => 'Carga voluminosa',
        };
    }
}
