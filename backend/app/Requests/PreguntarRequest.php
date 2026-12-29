<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreguntarRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'max:500'],
            'historial' => ['array', 'max:6'],
            'historial.*' => ['array:rol,texto'],
            'historial.*.rol' => ['required', Rule::in(['persona', 'asistente'])],
            'historial.*.texto' => ['required', 'string', 'max:1500'],
        ];
    }
}
