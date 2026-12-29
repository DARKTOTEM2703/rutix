<?php

namespace App\Http\Requests\Envios;

use App\Models\Enums\EstadoEnvio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarEnviosRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoEnvio::class)],
            'buscar' => ['nullable', 'string', 'max:50'],
        ];
    }
}
