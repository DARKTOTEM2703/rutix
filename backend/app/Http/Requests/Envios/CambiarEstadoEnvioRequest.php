<?php

namespace App\Http\Requests\Envios;

use App\Models\Enums\EstadoEnvio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoEnvioRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoEnvio::class)],
            'nota' => ['nullable', 'string', 'max:500'],
        ];
    }
}
