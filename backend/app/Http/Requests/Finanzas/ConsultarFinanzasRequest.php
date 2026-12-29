<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarFinanzasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('finanzas.ver_movimientos');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mes' => ['nullable', 'date_format:Y-m'],
        ];
    }
}
