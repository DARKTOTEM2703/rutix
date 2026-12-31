<?php

namespace App\Requests;

use App\Enums\TipoPaquete;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class GuardarEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('envios.crear');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'contacto_nombre' => ['required', 'string', 'max:255'],
            'contacto_email' => ['required', 'email', 'max:255'],
            'contacto_telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+() \-]{7,20}$/'],
            'origen' => ['required', 'string', 'min:10', 'max:500'],
            'destino' => ['required', 'string', 'min:10', 'max:500', 'different:origen'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'fecha_entrega' => ['nullable', 'date', 'after_or_equal:'.now('America/Mexico_City')->toDateString()],
            'tipo_paquete' => ['required', Rule::enum(TipoPaquete::class)],
            'peso_kg' => ['required', 'numeric', 'min:0.1', 'max:30000'],
            'valor_declarado' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'asegurado' => ['boolean'],
            'urgente' => ['boolean'],
            'imagen' => ['nullable', File::image()->max(2048)->types(['jpg', 'jpeg', 'png', 'webp'])],
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $datos = $this->safe()->except(['imagen', 'valor_declarado']);

        return [
            ...$datos,
            'valor_declarado_centavos' => (int) round((float) $this->validated('valor_declarado') * 100),
            'asegurado' => $this->boolean('asegurado'),
            'urgente' => $this->boolean('urgente'),
        ];
    }
}
