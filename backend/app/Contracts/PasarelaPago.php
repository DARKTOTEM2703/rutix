<?php

namespace App\Contracts;

use App\Models\Envio;

interface PasarelaPago
{
    /** @return array{id: string, url: string} */
    public function crearSesion(Envio $envio): array;
}
