<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DevolverExpedienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('repartidores.aprobar');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:500']];
    }
}
