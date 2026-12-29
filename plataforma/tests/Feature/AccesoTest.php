<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    public function test_entra_y_renueva_la_sesion(): void
    {
        $u = $this->usuario();
        $this->get('/entrar')->assertOk();
        $antes = session()->getId();
        $this->post('/entrar', ['email' => strtoupper($u->email), 'password' => 'password'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($u);
        $this->assertNotSame($antes, session()->getId());
    }

    public function test_limita_los_intentos(): void
    {
        $u = $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['email' => $u->email, 'password' => 'mala']);
        }
        $this->post('/entrar', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cuenta_suspendida_no_entra_y_pierde_la_sesion_abierta(): void
    {
        $u = $this->usuario();
        $this->actingAs($u)->get('/panel')->assertOk();
        $u->forceFill(['estado' => EstadoCuenta::Suspendido])->save();
        $this->get('/panel')->assertRedirect('/entrar');
        $this->post('/entrar', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_registro_no_permite_elegir_rol(): void
    {
        $this->post('/registro', ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'claveSegura123',
            'password_confirmation' => 'claveSegura123', 'rol_id' => 1, 'estado' => 'activo'])->assertRedirect('/panel');
        $this->assertSame(Rol::Cliente, User::query()->where('email', 'ana@example.com')->firstOrFail()->rol_id);
    }

    public function test_toda_ruta_privada_exige_sesion(): void
    {
        $publicas = ['inicio', 'rastreo', 'webhooks.stripe', 'login', 'registro'];
        $revisadas = 0;
        foreach (app('router')->getRoutes() as $ruta) {
            $nombre = (string) $ruta->getName();
            if (! str_starts_with((string) $ruta->getActionName(), 'App\\') || in_array($nombre, $publicas, true) || in_array($ruta->uri(), ['entrar', 'registro'], true)) {
                continue;
            }
            $this->assertContains('auth', $ruta->gatherMiddleware(), $ruta->uri());
            $revisadas++;
        }
        $this->assertGreaterThan(10, $revisadas);
    }

    public function test_permisos_por_rol_en_cuentas(): void
    {
        $cliente = $this->usuario();
        $admin = $this->usuario(Rol::Administrador);
        $this->actingAs($cliente)->get('/usuarios')->assertForbidden();
        $this->actingAs($cliente)->post("/usuarios/{$cliente->id}/estado", ['estado' => 'activo'])->assertForbidden();
        $this->actingAs($admin)->get('/usuarios')->assertOk();
        $this->actingAs($admin)->post("/usuarios/{$cliente->id}/estado", ['estado' => 'suspendido'])->assertSessionHasNoErrors();
        $this->assertSame(EstadoCuenta::Suspendido, $cliente->refresh()->estado);
        $this->actingAs($admin)->post("/usuarios/{$admin->id}/estado", ['estado' => 'suspendido'])->assertForbidden();
    }

    public function test_paginas_por_rol_y_cabeceras(): void
    {
        foreach (Rol::cases() as $rol) {
            $this->actingAs($this->usuario($rol))->get('/panel')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
            $this->get('/envios')->assertOk();
        }
    }
}
