<?php

namespace App\Http\Requests;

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
        ];
    }
}
