<?php

namespace App\Http\Requests\Envios;

use Illuminate\Foundation\Http\FormRequest;

class EntregarEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('entregar', $this->route('envio'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pin' => ['required', 'digits:6'],
        ];
    }
}
