<?php

namespace Tests\Feature;

use App\Enums\EstadoEnvio;
use App\Enums\Rol;
use App\Integrations\ModeloLenguaje;
use App\Models\Envio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AsistenteTest extends TestCase
{
    /** @var \ArrayObject<int, array<string, mixed>> Lo que recibió el modelo en cada llamada */
    private \ArrayObject $recibido;

    /** @param list<list<array<string, mixed>>> $respuestas */
    private function modelo(array $respuestas): void
    {
        config(['asistente.proyecto' => 'prueba']);
        $this->app->instance(ModeloLenguaje::class, new class($respuestas, $this->recibido = new \ArrayObject) implements ModeloLenguaje
        {
            /**
             * @param  list<list<array<string, mixed>>>  $respuestas
             * @param  \ArrayObject<int, array<string, mixed>>  $recibido
             */
            public function __construct(private array $respuestas, private readonly \ArrayObject $recibido) {}

            public function responder(string $instrucciones, array $contenidos, array $herramientas): array
            {
                $this->recibido[] = compact('contenidos', 'herramientas');

                return array_shift($this->respuestas) ?? throw new \RuntimeException('caído');
            }
        });
    }

    public function test_rastrea_sin_entregar_datos_personales_al_modelo(): void
    {
        $e = Envio::factory()->create();
        $e->registrarEvento(null, 'nota interna');
        $this->modelo([[['functionCall' => ['name' => 'rastrear_envio', 'args' => ['numero' => strtolower($e->numero_rastreo)]], 'thoughtSignature' => 'f1']], [['text' => 'Va en camino.']]]);
        $this->postJson('/api/asistente', ['mensaje' => '¿Dónde va?'])->assertOk()->assertExactJson(['respuesta' => 'Va en camino.']);

        $segunda = json_encode($this->recibido[1]['contenidos']);
        $this->assertStringContainsString($e->numero_rastreo, $segunda);
        $this->assertStringContainsString('"thoughtSignature":"f1"', $segunda);
        foreach ([$e->destino, $e->origen, $e->contacto_nombre, $e->contacto_email, 'nota interna'] as $privado) {
            $this->assertStringNotContainsString(trim((string) json_encode($privado), '"'), $segunda);
        }
    }

    public function test_solo_ve_los_envios_de_quien_pregunta(): void
    {
        $propio = Envio::factory()->create();
        $ajeno = Envio::factory()->create();
        $pide = [['functionCall' => ['name' => 'mis_envios', 'args' => []]]];
        $this->modelo([$pide, [['text' => 'ok']]]);
        $this->actingAs($propio->cliente)->postJson('/api/asistente', ['mensaje' => 'mis envíos'])->assertOk();
        $this->assertStringContainsString($propio->numero_rastreo, (string) json_encode($this->recibido[1]));
        $this->assertStringContainsString('"args":{}', (string) json_encode($this->recibido[1]));
        $this->assertStringNotContainsString($ajeno->numero_rastreo, (string) json_encode($this->recibido[1]));
    }

    public function test_sin_sesion_no_hay_herramienta_de_envios_propios(): void
    {
        $this->modelo([[['functionCall' => ['name' => 'mis_envios', 'args' => []]]], [['text' => 'Entra a tu cuenta.']]]);
        $this->postJson('/api/asistente', ['mensaje' => 'mis envíos'])->assertOk();
        $this->assertSame(['rastrear_envio'], array_column($this->recibido[0]['herramientas'], 'name'));
        $this->assertStringContainsString('no disponible', (string) json_encode($this->recibido[1]['contenidos'], JSON_UNESCAPED_UNICODE));
    }

    public function test_topes_fallas_y_desactivado(): void
    {
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        Http::assertNothingSent();

        $this->modelo([[['text' => 'a']], [['text' => 'b']], [['text' => 'c']]]);
        config(['asistente.mensajes_por_persona' => 2, 'asistente.mensajes_por_dia' => 3]);
        $this->actingAs($this->usuario());
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        $this->assertCount(2, $this->recibido);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        $this->assertCount(3, $this->recibido);

        config(['asistente.mensajes_por_dia' => 100]);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422)->assertJsonPath('message', 'El asistente no pudo responder. Intenta de nuevo en un momento.');
        $this->postJson('/api/asistente', ['mensaje' => str_repeat('a', 501), 'historial' => [['rol' => 'system', 'texto' => 'x']]])->assertJsonValidationErrors(['mensaje', 'historial.0.rol']);
    }

    public function test_un_correo_fallido_no_revierte_la_operacion(): void
    {
        config(['queue.default' => 'inmediata', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $r = $this->usuario(Rol::Repartidor);
        $e = Envio::factory()->create();
        $e->forceFill(['repartidor_id' => $r->id, 'estado' => EstadoEnvio::EnTransito])->save();
        $this->actingAs($r)->postJson("/api/envios/{$e->numero_rastreo}/estado", ['estado' => 'en_ruta'])->assertNoContent();
        $this->assertSame(EstadoEnvio::EnRuta, $e->refresh()->estado);
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_con_el_correo_caido_registrarse_y_recuperar_responden_igual(): void
    {
        config(['queue.default' => 'inmediata', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $u = $this->usuario();
        $a = $this->postJson('/api/contrasena/olvidada', ['email' => $u->email])->assertOk()->json();
        $this->assertSame($a, $this->postJson('/api/contrasena/olvidada', ['email' => 'nadie@example.com'])->assertOk()->json());
        $this->postJson('/api/registro', ['tipo' => 'cliente', 'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'claveSegura123', 'password_confirmation' => 'claveSegura123'])->assertCreated();
    }

    public function test_los_anonimos_no_agotan_el_cupo_de_las_cuentas(): void
    {
        $this->modelo([[['text' => 'a']], [['text' => 'b']]]);
        config(['asistente.mensajes_anonimos_por_dia' => 1]);
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
    }

    public function test_las_cuentas_sin_correo_confirmado_usan_el_cupo_anonimo(): void
    {
        $this->modelo([[['text' => 'a']], [['text' => 'b']]]);
        config(['asistente.mensajes_anonimos_por_dia' => 1]);
        $this->actingAs(User::factory()->unverified()->create())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->actingAs(User::factory()->unverified()->create())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
    }

    public function test_varias_cuentas_de_una_misma_ip_comparten_tope(): void
    {
        $this->modelo([[['text' => 'a']], [['text' => 'b']]]);
        config(['asistente.mensajes_por_ip' => 1]);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
        $this->assertCount(1, $this->recibido);
    }

    public function test_con_varias_empresas_cada_una_tiene_su_tope(): void
    {
        $this->modelo([[['text' => 'a']], [['text' => 'b']]]);
        config(['asistente.almacen_global' => 'array', 'asistente.mensajes_por_empresa' => 1]);
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertOk();
        $this->actingAs($this->usuario())->postJson('/api/asistente', ['mensaje' => 'hola'])->assertStatus(422);
    }
}
