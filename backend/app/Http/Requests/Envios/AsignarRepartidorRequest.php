<?php

namespace App\Http\Requests\Envios;

use Illuminate\Foundation\Http\FormRequest;

class AsignarRepartidorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('asignar', $this->route('envio'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'repartidor_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
