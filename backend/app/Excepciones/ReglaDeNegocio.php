<?php

namespace App\Excepciones;

use Illuminate\Http\JsonResponse;

/** Operación rechazada por una regla del dominio; el mensaje es apto para el usuario. */
class ReglaDeNegocio extends \DomainException
{
    /** Es un rechazo esperado: no ensucia el registro de errores. */
    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
