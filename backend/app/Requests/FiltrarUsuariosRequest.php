<?php

namespace App\Requests;

use App\Enums\EstadoCuenta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarUsuariosRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', Rule::enum(EstadoCuenta::class)],
        ];
    }
}
