<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Enums\EstadoCuenta;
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
