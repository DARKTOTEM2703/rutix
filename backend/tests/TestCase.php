<?php

namespace Tests;

use App\Models\Enums\EstadoCuenta;
use App\Models\Enums\Rol;
use App\Models\Repartidor;
use App\Models\User;
use App\Services\Envios\CalculadorDistancia;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesPermisosSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->distancia(100.0);
    }

    protected function distancia(?float $km): void
    {
        $this->app->instance(CalculadorDistancia::class, new class($km) implements CalculadorDistancia
        {
            public function __construct(private readonly ?float $km) {}

            public function kilometros(string $origen, string $destino): ?float
            {
                return $this->km;
            }
        });
    }

    protected function usuario(Rol $rol = Rol::Cliente): User
    {
        $usuario = User::factory()->rol($rol)->create();
        if ($rol === Rol::Repartidor) {
            Repartidor::query()->forceCreate(['user_id' => $usuario->id, 'estado' => EstadoCuenta::Activo]);
        }

        return $usuario;
    }
}
