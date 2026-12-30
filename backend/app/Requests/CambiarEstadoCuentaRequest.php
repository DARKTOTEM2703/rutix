<?php

namespace App\Requests;

use App\Enums\EstadoCuenta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoCuentaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in([EstadoCuenta::Activo->value, EstadoCuenta::Suspendido->value])],
            // Fecha de envío del expediente que se revisó: si cambió mientras tanto, no se aprueba.
            'expediente' => ['nullable', 'date'],
        ];
    }
}
