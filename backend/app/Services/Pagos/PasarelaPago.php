<?php

namespace App\Services\Pagos;

use App\Models\Envio;

interface PasarelaPago
{
    /** @return array{id: string, url: string} */
    public function crearSesion(Envio $envio): array;

    /** @return array{estado: 'abierta'|'completada'|'vencida', url: string|null} */
    public function consultarSesion(string $id): array;

    /** Cierra una sesión abierta para que ya no se pueda pagar. */
    public function cerrarSesion(string $id): void;
}
