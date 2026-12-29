<?php

namespace App\Excepciones;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Operación rechazada por una regla del dominio; el mensaje es apto para el usuario. */
class ReglaDeNegocio extends \DomainException
{
    public function report(): bool
    {
        return true;
    }

    public function render(Request $request): Response|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage()], 422)
            : back()->withInput($request->except('pin', 'password'))->withErrors(['operacion' => $this->getMessage()]);
    }
}
