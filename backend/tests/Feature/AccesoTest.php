<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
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
        Notification::assertSentTo($u, VerifyEmail::class, function (VerifyEmail $n) use ($u, &$enlace) {
            $enlace = $n->toMail($u)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('http://localhost:3000/api/correo/verificar/', $enlace);
        $ruta = substr($enlace, strlen('http://localhost:3000'));
        $this->get($ruta.'x')->assertForbidden();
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
        Notification::assertSentTo($u, ResetPassword::class, function (ResetPassword $n) use (&$token) {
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
        $intruso = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        $this->google(true);
        $this->get('/api/auth/google/callback')->assertRedirect('http://localhost:3000/panel');
        $this->assertAuthenticatedAs($intruso);
        $this->assertNull($intruso->refresh()->password);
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
        $publicas = ['rastreo', 'sesion.ver', 'webhooks.stripe', 'verification.verify'];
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
}
