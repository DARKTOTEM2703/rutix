<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegistroRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->string('email'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $repartidor = Rule::requiredIf($this->input('tipo') === 'repartidor');

        return [
            'tipo' => ['required', Rule::in(['cliente', 'repartidor'])],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'telefono' => [$repartidor, 'nullable', 'string', 'max:20', 'regex:/^[0-9+() \-]{7,20}$/'],
            'vehiculo' => [$repartidor, 'nullable', 'string', 'max:50'],
            'placa' => [$repartidor, 'nullable', 'string', 'max:20'],
        ];
    }
}
