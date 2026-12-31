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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
        $this->actingAs($this->usuario())->postJson('/api/envios', [...$this->datos(), 'costo_centavos' => 1, 'estado_pago' => 'pagado', 'asegurado' => 1, 'urgente' => 1])->assertCreated();
        $e = Envio::query()->sole();
        // (50 + 100*10 + 2*5*1.2 + 1000*0.05) * 1.25
        $this->assertSame(139000, $e->costo_centavos);
        $this->assertSame('pendiente', $e->estado_pago->value);
        $this->assertLessThanOrEqual(20, strlen($e->numero_rastreo));
    }

    public function test_sin_distancia_no_cotiza_ni_registra(): void
    {
        $this->distancia(null);
        $this->actingAs($this->usuario())->postJson('/api/envios/cotizar', $this->datos())->assertStatus(422);
        $this->postJson('/api/envios', $this->datos())->assertStatus(422);
        $this->assertSame(0, Envio::query()->count());
    }

    public function test_rechaza_php_disfrazado_de_imagen_y_guarda_en_privado(): void
    {
        Storage::fake('local');
        $json = ['Accept' => 'application/json'];
        $falso = UploadedFile::fake()->createWithContent('foto.php', '<?php echo 1;')->mimeType('image/png');
        $this->actingAs($this->usuario())->post('/api/envios', [...$this->datos(), 'imagen' => $falso], $json)->assertJsonValidationErrors('imagen');
        $this->assertSame(0, Envio::query()->count());

        $this->post('/api/envios', [...$this->datos(), 'imagen' => UploadedFile::fake()->image('a.png')], $json)->assertCreated();
        $e = Envio::query()->sole();
        Storage::disk('local')->assertExists($e->imagen);
        $this->get("/api/envios/{$e->numero_rastreo}/imagen")->assertOk();
        $this->actingAs($this->usuario())->get("/api/envios/{$e->numero_rastreo}/imagen")->assertForbidden();
    }

    public function test_cada_quien_ve_solo_lo_suyo(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario())->getJson("/api/envios/{$e->numero_rastreo}")->assertForbidden();
        $this->getJson('/api/envios')->assertJsonPath('meta.total', 0);
        $this->actingAs($e->cliente)->getJson("/api/envios/{$e->numero_rastreo}")->assertOk()->assertJsonPath('acciones.pagar', true)->assertJsonPath('acciones.estados', []);

        // La lista y la policy deben coincidir para todos los roles.
        foreach (Rol::cases() as $rol) {
            $u = $this->usuario($rol);
            $this->assertSame($u->can('view', $e), Envio::query()->visiblesPara($u)->whereKey($e->id)->exists(), $rol->name);
            $this->actingAs($u)->getJson('/api/panel')->assertOk();
        }
    }

    public function test_recorrido_completo_hasta_la_entrega_con_pin(): void
    {
        Notification::fake();
        $e = Envio::factory()->create();
        [$admin, $bodega, $rep] = [$this->usuario(Rol::Administrador), $this->usuario(Rol::Bodeguista), $this->usuario(Rol::Repartidor)];
        $url = "/api/envios/{$e->numero_rastreo}";
        $mover = fn (User $u, EstadoEnvio $s) => $this->actingAs($u)->postJson("$url/estado", ['estado' => $s->value]);

        $mover($bodega, EstadoEnvio::RecibidoBodega)->assertNoContent();
        $mover($rep, EstadoEnvio::CargadoCamion)->assertForbidden();
        $mover($bodega, EstadoEnvio::CargadoCamion)->assertNoContent();
        $mover($rep, EstadoEnvio::EnTransito)->assertForbidden();
        $this->actingAs($admin)->postJson("$url/repartidor", ['repartidor_id' => $rep->id])->assertNoContent();
        $mover($rep, EstadoEnvio::EnTransito)->assertNoContent();
        $this->putJson("$url/ubicacion", ['lat' => 20.9, 'lng' => -89.6])->assertNoContent();
        $mover($rep, EstadoEnvio::EnRuta)->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('acciones.entregar', true)->assertJsonMissingPath('data.pin_hash');

        $pin = '';
        Notification::assertSentOnDemand(PinDeEntrega::class, function (PinDeEntrega $n, array $c, AnonymousNotifiable $a) use (&$pin, $e) {
            $pin = $n->pin;

            return $a->routes['mail'] === $e->contacto_email;
        });
        $this->postJson("$url/entrega", ['pin' => $pin === '000000' ? '111111' : '000000'])->assertStatus(422);
        $this->assertSame(1, $e->refresh()->pin_intentos);
        $this->postJson("$url/entrega", ['pin' => $pin])->assertNoContent();
        $this->assertSame(EstadoEnvio::Entregado, $e->refresh()->estado);
        $this->assertNull($e->pin_hash);
        Notification::assertSentTo($e->cliente, EnvioActualizado::class);
    }

    public function test_avisos_en_la_aplicacion(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario(Rol::Bodeguista))->postJson("/api/envios/{$e->numero_rastreo}/estado", ['estado' => 'recibido_bodega'])->assertNoContent();
        $this->getJson('/api/avisos')->assertJsonPath('sin_leer', 0);
        $this->actingAs($e->cliente)->getJson('/api/avisos')->assertJsonPath('sin_leer', 1)->assertJsonPath('avisos.0.numero', $e->numero_rastreo);
        $this->postJson('/api/avisos/leer')->assertNoContent();
        $this->getJson('/api/avisos')->assertJsonPath('sin_leer', 0);
    }

    public function test_bloquea_el_pin_y_nadie_marca_entregado_sin_el(): void
    {
        $rep = $this->usuario(Rol::Repartidor);
        $e = Envio::factory()->create(['estado' => EstadoEnvio::EnRuta, 'repartidor_id' => $rep->id, 'pin_hash' => bcrypt('123456'), 'pin_intentos' => 5]);
        $this->actingAs($rep)->postJson("/api/envios/{$e->numero_rastreo}/entrega", ['pin' => '123456'])->assertStatus(422);
        $this->actingAs($this->usuario(Rol::SuperAdmin))->postJson("/api/envios/{$e->numero_rastreo}/estado", ['estado' => 'entregado'])->assertStatus(422);
        $this->assertSame(EstadoEnvio::EnRuta, $e->refresh()->estado);
    }

    public function test_transicion_invalida_y_ubicacion_ajena(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario(Rol::Administrador))->postJson("/api/envios/{$e->numero_rastreo}/estado", ['estado' => 'en_ruta'])->assertStatus(422);
        $this->assertSame(EstadoEnvio::Procesando, $e->refresh()->estado);
        $e->forceFill(['estado' => EstadoEnvio::EnTransito, 'repartidor_id' => $this->usuario(Rol::Repartidor)->id])->save();
        $this->actingAs($this->usuario(Rol::Repartidor))->putJson("/api/envios/{$e->numero_rastreo}/ubicacion", ['lat' => 1, 'lng' => 1])->assertForbidden();
    }

    public function test_rastreo_publico_sin_datos_personales(): void
    {
        $e = Envio::factory()->create();
        $e->registrarEvento(null, 'nota interna');
        $r = $this->getJson('/api/rastreo/'.strtolower($e->numero_rastreo))->assertOk()->json();
        $this->assertSame(['numero', 'estado', 'eventos'], array_keys($r));
        $this->assertSame(['id', 'estado', 'fecha'], array_keys($r['eventos'][0]));
        $this->getJson('/api/rastreo/NOEXISTE')->assertNotFound()->assertJsonPath('message', 'No encontramos ese número de rastreo.');
    }

    public function test_la_lista_no_genera_consultas_por_fila(): void
    {
        $admin = $this->usuario(Rol::Administrador);
        Envio::factory()->count(3)->create();
        $contar = function () use ($admin): int {
            $n = 0;
            DB::listen(function () use (&$n) {
                $n++;
            });
            $this->actingAs($admin->fresh())->getJson('/api/envios')->assertOk();

            return $n;
        };
        $pocas = $contar();
        Envio::factory()->count(15)->create();
        $this->assertLessThanOrEqual($pocas, $contar());
        $this->getJson('/api/envios?buscar=%25&estado=procesando')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_la_ruta_muestra_solo_las_paradas_propias_y_primero_lo_urgente(): void
    {
        $r = $this->usuario(Rol::Repartidor);
        $crear = fn (array $datos) => tap(Envio::factory()->create(), fn (Envio $e) => $e->forceFill(['repartidor_id' => $r->id, 'estado' => EstadoEnvio::EnRuta, 'asignado_en' => now(), 'urgente' => false, ...$datos])->save())->numero_rastreo;
        $normal = $crear([]);
        $urgente = $crear(['urgente' => true, 'estado' => EstadoEnvio::CargadoCamion]);
        $crear(['estado' => EstadoEnvio::Entregado]);
        $crear(['repartidor_id' => $this->usuario(Rol::Repartidor)->id]);
        $this->assertSame([$urgente, $normal], $this->actingAs($r)->getJson('/api/ruta')->assertOk()->json('data.*.numero'));
        $this->actingAs($this->usuario())->getJson('/api/ruta')->assertForbidden();
    }

    public function test_reenvia_el_pin_sin_dar_intentos_y_limita_las_salidas(): void
    {
        Notification::fake();
        $r = $this->usuario(Rol::Repartidor);
        $e = Envio::factory()->create();
        $e->forceFill(['repartidor_id' => $r->id, 'estado' => EstadoEnvio::EnTransito])->save();
        $url = "/api/envios/{$e->numero_rastreo}";
        $this->actingAs($r)->postJson("$url/pin")->assertStatus(422);
        $this->postJson("$url/estado", ['estado' => 'en_ruta'])->assertNoContent();
        $e->forceFill(['pin_intentos' => 4])->save();
        $antes = $e->refresh()->pin_hash;
        $this->postJson("$url/pin")->assertNoContent();
        $this->assertNotSame($antes, $e->refresh()->pin_hash);
        $this->assertSame(4, $e->pin_intentos);
        Notification::assertSentOnDemandTimes(PinDeEntrega::class, 2);
        $this->actingAs($e->cliente)->postJson("$url/pin")->assertForbidden();

        $this->actingAs($r);
        foreach ([204, 204, 422] as $esperado) {
            $this->postJson("$url/estado", ['estado' => 'intento_fallido'])->assertNoContent();
            $this->postJson("$url/estado", ['estado' => 'en_ruta'])->assertStatus($esperado);
        }
        $this->travel(1)->days();
        $this->postJson("$url/estado", ['estado' => 'en_ruta'])->assertNoContent();
        $this->getJson('/api/envios/NO-EXISTE')->assertNotFound()->assertExactJson(['message' => 'No encontramos lo que buscas.']);
    }

    public function test_la_entrega_deseada_se_valida_con_la_fecha_de_mexico(): void
    {
        // 30 de diciembre, 23:00 en Ciudad de México; en UTC ya es 31.
        $this->travelTo(Carbon::parse('2026-12-31 05:00:00', 'UTC'));
        $this->actingAs($this->usuario());

        $this->postJson('/api/envios', [...$this->datos(), 'fecha_entrega' => '2026-12-29'])->assertJsonValidationErrors('fecha_entrega');
        $this->postJson('/api/envios', [...$this->datos(), 'fecha_entrega' => '2026-12-30'])->assertCreated();
    }
}
