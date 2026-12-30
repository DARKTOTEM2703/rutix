<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReembolsarEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('finanzas.registrar_pagos');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['referencia' => ['required', 'string', 'max:100']];
    }
}
