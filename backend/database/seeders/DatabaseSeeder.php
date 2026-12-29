<?php

namespace Database\Seeders;

use App\Models\Enums\EstadoCuenta;
use App\Models\Enums\Rol;
use App\Models\Envio;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermisosSeeder::class);

        // Cuentas de demostración con contraseña conocida: nunca fuera de local.
        if (! app()->environment('local')) {
            return;
        }

        foreach (Rol::cases() as $rol) {
            $usuario = User::factory()->rol($rol)->create([
                'name' => "Demo {$rol->etiqueta()}",
                'email' => strtolower($rol->name).'@demo.test',
            ]);

            if ($rol === Rol::Repartidor) {
                Repartidor::query()->forceCreate(['user_id' => $usuario->id, 'estado' => EstadoCuenta::Activo]);
            }
            if ($rol === Rol::Cliente) {
                Envio::factory()->count(8)->for($usuario, 'cliente')->create();
            }
        }
    }
}
