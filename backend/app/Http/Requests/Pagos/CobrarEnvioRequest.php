<?php

namespace App\Http\Requests\Pagos;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CobrarEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('finanzas.registrar_pagos');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'metodo' => ['required', Rule::in(['efectivo', 'transferencia'])],
            'referencia' => ['nullable', 'string', 'max:100', 'required_if:metodo,transferencia'],
        ];
    }
}
