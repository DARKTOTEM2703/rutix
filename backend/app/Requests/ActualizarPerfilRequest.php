<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarPerfilRequest extends FormRequest
{
    /**
     * El repartidor cambia su teléfono, no su nombre: ese se revisó contra su identificación.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->user()?->repartidor
            ? ['telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+() \-]{7,20}$/']]
            : ['name' => ['required', 'string', 'max:100']];
    }
}
