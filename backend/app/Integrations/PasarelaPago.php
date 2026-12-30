<?php

namespace App\Integrations;

use App\Models\Envio;

interface PasarelaPago
{
    /** @return array{id: string, url: string} */
    public function crearSesion(Envio $envio): array;

    /**
     * `pago` solo viene cuando la pasarela ya cobró.
     *
     * @return array{estado: 'abierta'|'completada'|'vencida', url: string|null, pago?: array{centavos: int, moneda: string}}
     */
    public function consultarSesion(string $id): array;

    /** Cierra una sesión abierta para que ya no se pueda pagar. */
    public function cerrarSesion(string $id): void;
}
