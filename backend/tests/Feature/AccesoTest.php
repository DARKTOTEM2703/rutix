<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use App\Notifications\RestablecerContrasena;
use App\Notifications\VerificarCorreo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    /** @return array<string, mixed> */
    private function alta(string $tipo = 'cliente'): array
    {
        return ['tipo' => $tipo, 'name' => 'Ana', 'email' => 'Ana@Example.com', 'password' => 'claveSegura123', 'password_confirmation' => 'claveSegura123'];
    }

    public function test_entra_renueva_la_sesion_y_sale(): void
    {
        $u = $this->usuario();
        $this->getJson('/api/sesion')->assertOk()->assertJsonPath('usuario', null)->assertCookie('XSRF-TOKEN');
        $antes = session()->getId();
        $this->postJson('/api/sesion', ['email' => strtoupper($u->email), 'password' => 'password'])->assertOk()->assertJsonPath('data.permisos', ['envios.crear', 'envios.ver', 'pwa.tracking']);
        $this->assertNotSame($antes, session()->getId());
        $this->deleteJson('/api/sesion')->assertNoContent();
        $this->assertGuest();
    }

    public function test_limita_los_intentos(): void
    {
        $u = $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'mala'])->assertStatus(422);
        }
        $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_cambiar_de_ip_no_evade_el_limite_por_cuenta(): void
    {
        $u = $this->usuario();
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'mala'], ['X-Forwarded-For' => "9.9.9.{$i}"])->assertStatus(422);
        }
        $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'password'], ['X-Forwarded-For' => '9.9.9.99'])->assertStatus(429);
    }

    private function bloquearCuenta(string $email): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/api/sesion', ['email' => $email, 'password' => 'mala'], ['X-Forwarded-For' => "9.9.9.{$i}"]);
        }
    }

    public function test_un_dispositivo_conocido_entra_aunque_otros_bloqueen_la_cuenta(): void
    {
        $u = $this->usuario();
        $datos = ['email' => $u->email, 'password' => 'password'];
        $marca = (string) $this->postJson('/api/sesion', $datos)->assertOk()->getCookie('dispositivo')?->getValue();
        $this->deleteJson('/api/sesion')->assertNoContent();
        $this->bloquearCuenta($u->email);

        $this->postJson('/api/sesion', $datos)->assertStatus(429);
        $this->withCredentials()->withCookie('dispositivo', 'otra')->postJson('/api/sesion', $datos)->assertStatus(429);
        $this->withCookie('dispositivo', $marca)->postJson('/api/sesion', $datos)->assertOk();
    }

    public function test_la_marca_de_dispositivo_caduca_al_cambiar_la_contrasena(): void
    {
        $u = $this->usuario();
        $marca = (string) $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'password'])->getCookie('dispositivo')?->getValue();
        $this->deleteJson('/api/sesion')->assertNoContent();
        $u->forceFill(['password' => 'otraClave456'])->save();
        $this->bloquearCuenta($u->email);
        $this->withCredentials()->withCookie('dispositivo', $marca)->postJson('/api/sesion', ['email' => $u->email, 'password' => 'otraClave456'])->assertStatus(429);
    }

    public function test_restablecer_la_contrasena_quita_el_bloqueo_por_cuenta(): void
    {
        $u = $this->usuario();
        $this->bloquearCuenta($u->email);
        $token = Password::createToken($u);
        $this->postJson('/api/contrasena/restablecer', ['email' => $u->email, 'token' => $token, 'password' => 'otraClave456', 'password_confirmation' => 'otraClave456'])->assertOk();
        $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'otraClave456'])->assertOk();
    }

    public function test_cuenta_suspendida_no_entra_y_pierde_la_sesion_abierta(): void
    {
        $u = $this->usuario();
        $this->actingAs($u)->getJson('/api/panel')->assertOk();
        $u->forceFill(['estado' => EstadoCuenta::Suspendido])->save();
        $this->getJson('/api/panel')->assertUnauthorized();
        $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'password'])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_el_registro_no_permite_elegir_rol_ni_operar_sin_verificar(): void
    {
        Notification::fake();
        $this->postJson('/api/registro', [...$this->alta(), 'rol_id' => 1, 'email_verified_at' => now()])->assertCreated()->assertJsonPath('data.rol', 'Cliente');
        $u = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->postJson('/api/envios', [])->assertForbidden();

        $enlace = '';
        Notification::assertSentTo($u, VerificarCorreo::class, function (VerificarCorreo $n) use ($u, &$enlace) {
            $enlace = $n->toMail($u)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('http://localhost:3000/api/correo/verificar/', $enlace);
        $ruta = substr($enlace, strlen('http://localhost:3000'));
        $this->get($ruta.'x')->assertForbidden();
        // Sin la sesión de la cuenta, o con la de otra, abrir el enlace no verifica nada.
        auth()->logout();
        $this->get($ruta)->assertRedirect('http://localhost:3000/entrar?'.http_build_query(['volver' => $ruta]));
        $this->actingAs($this->usuario())->get($ruta)->assertForbidden();
        $this->assertFalse($u->refresh()->hasVerifiedEmail());
        $this->actingAs($u);
        $this->get($ruta)->assertRedirect('http://localhost:3000/panel?correo=verificado');
        $this->assertTrue($u->refresh()->hasVerifiedEmail());
    }

    public function test_repartidor_nuevo_espera_aprobacion(): void
    {
        $this->postJson('/api/registro', $this->alta('repartidor'))->assertJsonValidationErrors(['telefono', 'vehiculo', 'placa']);
        $this->postJson('/api/registro', [...$this->alta('repartidor'), 'telefono' => '9991112233', 'vehiculo' => 'Moto', 'placa' => 'ABC-1'])
            ->assertCreated()->assertJsonPath('data.estado', 'pendiente');
        $u = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertFalse($u->esRepartidorActivo());
        // Sin expediente no se puede aprobar; el flujo completo está en ExpedienteTest.
        $this->actingAs($this->usuario(Rol::Administrador))->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo'])->assertStatus(422);
        $this->assertFalse($u->fresh()->esRepartidorActivo());
    }

    public function test_recupera_la_contrasena_sin_revelar_cuentas(): void
    {
        Notification::fake();
        $u = $this->usuario();
        $a = $this->postJson('/api/contrasena/olvidada', ['email' => 'nadie@example.com'])->assertOk()->json();
        $b = $this->postJson('/api/contrasena/olvidada', ['email' => $u->email])->assertOk()->json();
        $this->assertSame($a, $b);
        $token = '';
        Notification::assertSentTo($u, RestablecerContrasena::class, function (RestablecerContrasena $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $datos = ['email' => $u->email, 'password' => 'otraClave456', 'password_confirmation' => 'otraClave456'];
        $this->postJson('/api/contrasena/restablecer', [...$datos, 'token' => 'falso'])->assertStatus(422);
        $this->postJson('/api/contrasena/restablecer', [...$datos, 'token' => $token])->assertOk();
        $this->postJson('/api/contrasena/restablecer', [...$datos, 'token' => $token])->assertStatus(422);
        $this->postJson('/api/sesion', ['email' => $u->email, 'password' => 'otraClave456'])->assertOk();
    }

    private function google(bool $verificado, string $email = 'ana@example.com'): void
    {
        $g = (new UsuarioGoogle)->setRaw(['email_verified' => $verificado])->map(['id' => 'g-1', 'name' => 'Ana', 'email' => $email]);
        Socialite::shouldReceive('driver->user')->andReturn($g);
    }

    public function test_google_vincula_y_anula_la_contrasena_de_un_correo_no_verificado(): void
    {
        config(['session.driver' => 'database']);
        $intruso = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        DB::table('sessions')->insert(['id' => 'intruso', 'user_id' => $intruso->id, 'payload' => '', 'last_activity' => time()]);
        $this->google(true);
        $this->get('/api/auth/google/callback')->assertRedirect('http://localhost:3000/panel');
        $this->assertAuthenticatedAs($intruso);
        $this->assertNull($intruso->refresh()->password);
        $this->assertDatabaseMissing('sessions', ['id' => 'intruso']);
    }

    public function test_google_rechaza_correo_sin_verificar_y_cuenta_suspendida(): void
    {
        $this->google(false);
        $this->get('/api/auth/google/callback')->assertRedirect('http://localhost:3000/entrar?error=google');
        User::factory()->create(['email' => 'ana@example.com', 'estado' => EstadoCuenta::Suspendido]);
        $this->google(true);
        $this->get('/api/auth/google/callback');
        $this->assertGuest();
    }

    public function test_toda_ruta_privada_exige_sesion(): void
    {
        $publicas = ['marca.logo', 'asistente', 'rastreo', 'sesion.ver', 'webhooks.stripe', 'verification.verify'];
        $revisadas = 0;
        foreach (app('router')->getRoutes() as $ruta) {
            if (! str_starts_with((string) $ruta->getActionName(), 'App\\') || in_array($ruta->getName(), $publicas, true)) {
                continue;
            }
            $medios = $ruta->gatherMiddleware();
            $this->assertTrue(in_array('auth', $medios, true) || in_array('guest', $medios, true), $ruta->uri());
            $revisadas++;
        }
        $this->assertGreaterThan(20, $revisadas);
        $this->get('/api/envios')->assertUnauthorized();
    }

    public function test_permisos_en_cuentas(): void
    {
        $cliente = $this->usuario();
        $admin = $this->usuario(Rol::Administrador);
        $this->actingAs($cliente)->getJson('/api/usuarios')->assertForbidden();
        $this->postJson("/api/usuarios/{$cliente->id}/estado", ['estado' => 'activo'])->assertForbidden();
        $this->actingAs($admin)->getJson('/api/usuarios')->assertOk()->assertJsonMissingPath('data.0.permisos');
        $this->postJson("/api/usuarios/{$cliente->id}/estado", ['estado' => 'suspendido'])->assertNoContent();
        $this->assertSame(EstadoCuenta::Suspendido, $cliente->refresh()->estado);
        $this->postJson("/api/usuarios/{$admin->id}/estado", ['estado' => 'suspendido'])->assertForbidden();
    }

    public function test_cambia_la_contrasena_y_cierra_las_demas_sesiones(): void
    {
        config(['session.driver' => 'database']);
        $u = $this->usuario();
        $otro = $this->usuario();
        foreach (['robada' => $u->id, 'ajena' => $otro->id] as $id => $duenio) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $duenio, 'payload' => '', 'last_activity' => time()]);
        }
        $datos = ['password' => 'otraClave456', 'password_confirmation' => 'otraClave456'];
        $this->actingAs($u)->putJson('/api/perfil/contrasena', [...$datos, 'password_actual' => 'mala'])->assertJsonValidationErrors('password_actual');
        $this->putJson('/api/perfil/contrasena', [...$datos, 'password_actual' => 'password'])->assertNoContent();
        $this->assertAuthenticatedAs($u);
        $this->assertTrue(Hash::check('otraClave456', $u->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'robada']);
        $this->assertDatabaseHas('sessions', ['id' => 'ajena']);

        $u->forceFill(['password' => null])->save();
        $this->putJson('/api/perfil/contrasena', [...$datos, 'password_actual' => ''])->assertStatus(422);
        $this->putJson('/api/perfil/contrasena', [...$datos, 'password_actual' => 'x'])->assertStatus(422);
    }

    public function test_el_perfil_solo_cambia_lo_permitido(): void
    {
        $u = $this->usuario();
        $this->actingAs($u)->putJson('/api/perfil', ['name' => 'Nuevo', 'rol_id' => 1, 'email' => 'x@x.com', 'estado' => 'suspendido'])->assertNoContent();
        $this->assertSame(['Nuevo', $u->email, Rol::Cliente, EstadoCuenta::Activo], array_values($u->fresh()->only(['name', 'email', 'rol_id', 'estado'])));

        $r = $this->usuario(Rol::Repartidor);
        $this->actingAs($r)->putJson('/api/perfil', ['telefono' => '999 000 1122', 'name' => 'Otra Persona', 'placa' => 'ZZZ'])->assertNoContent();
        $this->assertSame($r->name, $r->fresh()->name);
        $this->assertSame(['999 000 1122', null], array_values($r->repartidor->fresh()->only(['telefono', 'placa'])));
    }

    public function test_busca_y_filtra_cuentas(): void
    {
        $ana = User::factory()->create(['name' => 'Ana_López']);
        User::factory()->create(['name' => 'AnaXLuis', 'estado' => EstadoCuenta::Suspendido]);
        $rep = $this->usuario(Rol::Repartidor);
        $rep->repartidor->forceFill(['estado' => EstadoCuenta::Pendiente, 'placa' => 'YUC-77'])->save();
        $this->actingAs($this->usuario(Rol::Administrador));
        $ids = fn (string $q) => $this->getJson("/api/usuarios?{$q}")->assertOk()->json('data.*.id');
        $this->assertSame([$ana->id], $ids('buscar='.urlencode('López')));
        if (DB::getDriverName() === 'pgsql') {
            $this->assertSame([$ana->id], $ids('buscar=ana_'), 'El guion bajo no es comodín');
        }
        $this->assertSame([$ana->id], $ids('buscar='.urlencode($ana->email)));
        $this->assertSame([$rep->id], $ids('buscar=yuc-77'));
        $this->assertSame([$rep->id], $ids('estado=pendiente'));
        $this->assertSame([$ana->id], $ids('estado=activo'));
        $this->assertSame([], $ids('buscar=yuc-77&estado=activo'));
        $this->getJson('/api/usuarios?estado=otro')->assertStatus(422);
    }

    public function test_el_registro_de_repartidor_exige_un_telefono_valido(): void
    {
        $this->postJson('/api/registro', ['tipo' => 'repartidor', 'name' => 'Luis', 'email' => 'luis@example.com',
            'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123',
            'telefono' => 'no tengo', 'vehiculo' => 'Moto', 'placa' => 'ABC123'])->assertJsonValidationErrors('telefono');
    }

    public function test_un_identificador_de_usuario_invalido_es_404(): void
    {
        $this->actingAs($this->usuario(Rol::Administrador));
        foreach (['abc', '99999999999999999999'] as $id) {
            $this->getJson("/api/usuarios/{$id}/expediente")->assertNotFound()->assertJsonPath('message', 'No encontramos lo que buscas.');
        }
    }
}
