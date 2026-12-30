<?php

namespace App\Requests;

use App\Enums\TipoPaquete;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class GuardarEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('sistema.empresa');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $numero = fn (float $min, float $max) => ['required', 'numeric', "between:{$min},{$max}"];
        $factores = array_column(TipoPaquete::cases(), 'value');

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'correo' => ['nullable', 'email', 'max:255'],
            // Sin SVG: puede contener código.
            'logo' => ['nullable', File::image()->max(1024)->types(['jpg', 'jpeg', 'png', 'webp'])],
            'tarifas' => ['required', 'array:base,por_km,por_kg,seguro,urgente,factores'],
            'tarifas.base' => $numero(0, 100000),
            'tarifas.por_km' => $numero(0, 10000),
            'tarifas.por_kg' => $numero(0, 10000),
            'tarifas.seguro' => $numero(0, 100),
            'tarifas.urgente' => $numero(0, 200),
            'tarifas.factores' => ['required', 'array:'.implode(',', $factores)],
            ...array_combine(array_map(fn (string $f) => "tarifas.factores.{$f}", $factores), array_fill(0, count($factores), $numero(0.1, 20))),
        ];
    }
}
