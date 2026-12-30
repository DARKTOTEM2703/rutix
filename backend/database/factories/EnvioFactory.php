<?php

namespace Database\Factories;

use App\Enums\EstadoEnvio;
use App\Enums\TipoPaquete;
use App\Models\Envio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Envio> */
class EnvioFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'numero_rastreo' => 'RUTIX-'.Str::upper(Str::random(12)),
            'cliente_id' => User::factory(),
            'contacto_nombre' => fake()->name(),
            'contacto_email' => fake()->safeEmail(),
            'contacto_telefono' => '9990000000',
            // Faker no tiene direcciones de México: se arman a mano.
            'origen' => fake()->numerify('Calle ## #### x ## y ##, Centro, 97000 Mérida, Yucatán'),
            'destino' => fake()->numerify('Calle ## #### x ## y ##, García Ginerés, 97070 Mérida, Yucatán'),
            'descripcion' => 'Paquete de prueba',
            'tipo_paquete' => TipoPaquete::Pequeno,
            'peso_kg' => 2,
            'costo_centavos' => 25000,
            'estado' => EstadoEnvio::Procesando,
            'estado_pago' => 'pendiente',
        ];
    }
}
