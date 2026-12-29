<?php

namespace Tests\Feature;

use App\Enums\EstadoEnvio;
use App\Enums\Rol;
use App\Models\Envio;
use App\Models\User;
use App\Notifications\EnvioActualizado;
use App\Notifications\PinDeEntrega;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnvioTest extends TestCase
{
    /** @return array<string, mixed> */
    private function datos(): array
    {
        return ['contacto_nombre' => 'Ana', 'contacto_email' => 'ana@example.com', 'contacto_telefono' => '9991234567',
            'origen' => 'Calle 1 número 2, Mérida', 'destino' => 'Calle 3 número 4, Cancún', 'descripcion' => 'Libros',
            'tipo_paquete' => 'paquete_pequeno', 'peso_kg' => 2, 'valor_declarado' => 1000];
    }

    public function test_el_servidor_calcula_el_costo_e_ignora_el_del_navegador(): void
    {
        $this->actingAs($this->usuario())->post('/envios', [...$this->datos(), 'costo_centavos' => 1, 'estado_pago' => 'pagado', 'asegurado' => 1, 'urgente' => 1])->assertSessionHasNoErrors();
        $e = Envio::query()->sole();
        // (50 + 100*10 + 2*5*1.2 + 1000*0.05) * 1.25
        $this->assertSame(139000, $e->costo_centavos);
        $this->assertSame('pendiente', $e->estado_pago->value);
        $this->assertLessThanOrEqual(20, strlen($e->numero_rastreo));
    }

    public function test_sin_distancia_usa_la_tarifa_simple(): void
    {
        $this->distancia(null);
        $this->actingAs($this->usuario())->post('/envios', $this->datos());
        $this->assertSame(8600, Envio::query()->sole()->costo_centavos);
        $this->post('/envios/cotizar', $this->datos())->assertSessionHas('cotizacion', '$86.00 MXN (tarifa sin distancia)');
        $this->get('/envios/nuevo')->assertOk()->assertSee('$86.00 MXN');
    }

    public function test_rechaza_php_disfrazado_de_imagen_y_guarda_en_privado(): void
    {
        Storage::fake('local');
        $falso = UploadedFile::fake()->createWithContent('foto.php', '<?php echo 1;')->mimeType('image/png');
        $this->actingAs($this->usuario())->post('/envios', [...$this->datos(), 'imagen' => $falso])->assertSessionHasErrors('imagen');
        $this->assertSame(0, Envio::query()->count());

        $this->post('/envios', [...$this->datos(), 'imagen' => UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
        $e = Envio::query()->sole();
        Storage::disk('local')->assertExists($e->imagen);
        $this->get("/envios/{$e->numero_rastreo}/imagen")->assertOk();
        $this->actingAs($this->usuario())->get("/envios/{$e->numero_rastreo}/imagen")->assertForbidden();
    }

    public function test_cada_quien_ve_solo_lo_suyo(): void
    {
        $e = Envio::factory()->create();
        $ajeno = $this->usuario();
        $this->actingAs($ajeno)->get("/envios/{$e->numero_rastreo}")->assertForbidden();
        $this->get('/envios')->assertDontSee($e->numero_rastreo);
        $this->actingAs($e->cliente)->get("/envios/{$e->numero_rastreo}")->assertOk();

        // La lista y la policy deben coincidir para todos los roles.
        foreach (Rol::cases() as $rol) {
            $u = $this->usuario($rol);
            $this->assertSame($u->can('view', $e), Envio::query()->visiblesPara($u)->whereKey($e->id)->exists(), $rol->name);
        }
    }

    public function test_recorrido_completo_hasta_la_entrega_con_pin(): void
    {
        Notification::fake();
        $e = Envio::factory()->create();
        [$admin, $bodega, $rep] = [$this->usuario(Rol::Administrador), $this->usuario(Rol::Bodeguista), $this->usuario(Rol::Repartidor)];
        $url = "/envios/{$e->numero_rastreo}";
        $mover = fn (User $u, EstadoEnvio $s) => $this->actingAs($u)->post("$url/estado", ['estado' => $s->value]);

        $mover($bodega, EstadoEnvio::RecibidoBodega)->assertSessionHasNoErrors();
        $mover($rep, EstadoEnvio::CargadoCamion)->assertForbidden();
        $mover($bodega, EstadoEnvio::CargadoCamion)->assertSessionHasNoErrors();
        $mover($rep, EstadoEnvio::EnTransito)->assertForbidden();
        $this->actingAs($admin)->post("$url/repartidor", ['repartidor_id' => $rep->id])->assertSessionHasNoErrors();
        $mover($rep, EstadoEnvio::EnTransito)->assertSessionHasNoErrors();
        $this->putJson("$url/ubicacion", ['lat' => 20.9, 'lng' => -89.6])->assertNoContent();
        $mover($rep, EstadoEnvio::EnRuta)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('Confirmar entrega');

        $pin = '';
        Notification::assertSentOnDemand(PinDeEntrega::class, function (PinDeEntrega $n, array $c, AnonymousNotifiable $a) use (&$pin, $e) {
            $pin = $n->pin;

            return $a->routes['mail'] === $e->contacto_email;
        });
        $this->post("$url/entrega", ['pin' => $pin === '000000' ? '111111' : '000000'])->assertSessionHasErrors('operacion');
        $this->assertSame(1, $e->refresh()->pin_intentos);
        $this->post("$url/entrega", ['pin' => $pin])->assertSessionHasNoErrors();
        $this->assertSame(EstadoEnvio::Entregado, $e->refresh()->estado);
        $this->assertNull($e->pin_hash);
        Notification::assertSentTo($e->cliente, EnvioActualizado::class);
    }

    public function test_bloquea_el_pin_y_nadie_marca_entregado_sin_el(): void
    {
        $rep = $this->usuario(Rol::Repartidor);
        $e = Envio::factory()->create(['estado' => EstadoEnvio::EnRuta, 'repartidor_id' => $rep->id, 'pin_hash' => bcrypt('123456'), 'pin_intentos' => 5]);
        $this->actingAs($rep)->post("/envios/{$e->numero_rastreo}/entrega", ['pin' => '123456'])->assertSessionHasErrors('operacion');
        $this->actingAs($this->usuario(Rol::SuperAdmin))->post("/envios/{$e->numero_rastreo}/estado", ['estado' => 'entregado'])->assertSessionHasErrors('operacion');
        $this->assertSame(EstadoEnvio::EnRuta, $e->refresh()->estado);
    }

    public function test_transicion_invalida_y_ubicacion_ajena(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario(Rol::Administrador))->post("/envios/{$e->numero_rastreo}/estado", ['estado' => 'en_ruta'])->assertSessionHasErrors('operacion');
        $this->assertSame(EstadoEnvio::Procesando, $e->refresh()->estado);
        $e->forceFill(['estado' => EstadoEnvio::EnTransito, 'repartidor_id' => $this->usuario(Rol::Repartidor)->id])->save();
        $this->actingAs($this->usuario(Rol::Repartidor))->putJson("/envios/{$e->numero_rastreo}/ubicacion", ['lat' => 1, 'lng' => 1])->assertForbidden();
    }

    public function test_rastreo_publico_sin_datos_personales(): void
    {
        $e = Envio::factory()->create(['contacto_nombre' => 'Persona Privada', 'destino' => 'Domicilio secreto 123']);
        $e->registrarEvento(null, 'nota interna');
        $this->get('/rastreo?numero='.strtolower($e->numero_rastreo))->assertOk()->assertSee('Procesando')
            ->assertDontSee('Persona Privada')->assertDontSee('Domicilio secreto')->assertDontSee('nota interna');
        $this->get('/rastreo?numero=NOEXISTE')->assertOk()->assertSee('No encontramos');
        $this->get('/')->assertOk();
    }

    public function test_la_lista_no_genera_consultas_por_fila(): void
    {
        $admin = $this->usuario(Rol::Administrador);
        Envio::factory()->count(3)->create();
        $contar = function () use ($admin): int {
            $n = 0;
            \DB::listen(function () use (&$n) {
                $n++;
            });
            $this->actingAs($admin->fresh())->get('/envios')->assertOk();

            return $n;
        };
        $pocas = $contar();
        Envio::factory()->count(15)->create();
        $this->assertLessThanOrEqual($pocas, $contar());
        $this->get('/envios?buscar=%25&estado=procesando')->assertOk()->assertSee('0 envíos');
    }
}
