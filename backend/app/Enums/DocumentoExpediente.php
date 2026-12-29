<?php

namespace App\Enums;

/** El valor es también la columna de `expedientes` donde se guarda la ruta del archivo. */
enum DocumentoExpediente: string
{
    case Foto = 'foto';
    case Identificacion = 'identificacion';
    case Licencia = 'licencia';
}
