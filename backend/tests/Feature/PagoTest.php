<?php

namespace Tests\Feature;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Integrations\PasarelaPago;
use App\Models\Envio;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PagoTest extends TestCase
{
    /** @var \ArrayObject<string, string> Estado de cada sesión en la pasarela simulada */
    private \ArrayObject $sesiones;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.webhook_secret' => 'secreto-de-prueba']);
        $this->app->instance(PasarelaPago::class, new class($this->sesiones = new \ArrayObject) implements PasarelaPago
        {
            /** @param \ArrayObject<string, string> $sesiones */
            public function __construct(private readonly \ArrayObject $sesiones) {}

            public function crearSesion(Envio $envio): array
            {
                $n = count($this->sesiones) ?: '';
                $this->sesiones["cs_prueba{$n}"] = 'abierta';

                return ['id' => "cs_prueba{$n}", 'url' => "https://checkout.stripe.com/prueba{$n}"];
            }

            public function consultarSesion(string $id): array
            {
                if ($this->sesiones[$id] === 'cobrada') {
                    return ['estado' => 'completada', 'url' => null, 'pago' => ['centavos' => 25000, 'moneda' => 'mxn']];
                }

                return ['estado' => $this->sesiones[$id], 'url' => str_replace('cs_', 'https://checkout.stripe.com/', $id)];
            }

            public function cerrarSesion(string $id): void
            {
                $this->sesiones[$id] = 'vencida';
            }
        });
    }

    /** @param array<string, mixed> $cambios */
    private function webhook(array $cambios = [], ?string $secreto = 'secreto-de-prueba'): TestResponse
    {
        $cuerpo = (string) json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_prueba', 'object' => 'checkout.session', 'payment_status' => 'paid', 'amount_total' => 25000, 'currency' => 'mxn', ...$cambios]]]);
        $t = time();
        $cab = $secreto === null ? [] : ['HTTP_STRIPE_SIGNATURE' => "t=$t,v1=".hash_hmac('sha256', "$t.$cuerpo", $secreto)];

        return $this->call('POST', '/webhooks/stripe', [], [], [], $cab, $cuerpo);
    }

    private function envioConPago(): Envio
    {
        $e = Envio::factory()->create();
        $this->actingAs($e->cliente)->postJson("/api/envios/{$e->numero_rastreo}/pago", ['amount' => 1])->assertOk()->assertJson(['url' => 'https://checkout.stripe.com/prueba']);
        $this->assertSame(25000, $e->pagos()->sole()->monto_centavos);

        return $e;
    }

    public function test_sin_firma_o_con_firma_falsa_no_se_paga(): void
    {
        $e = $this->envioConPago();
        $this->webhook(secreto: null)->assertStatus(400);
        $this->webhook(secreto: 'otro')->assertStatus(400);
        config(['services.stripe.webhook_secret' => null]);
        $this->webhook()->assertStatus(503);
        $this->assertSame(EstadoPago::Pendiente, $e->refresh()->estado_pago);
    }

    public function test_pago_valido_es_idempotente(): void
    {
        $e = $this->envioConPago();
        $this->webhook()->assertOk();
        $this->webhook()->assertOk();
        $this->assertSame(EstadoPago::Pagado, $e->refresh()->estado_pago);
        $this->assertSame(1, $e->eventos()->where('nota', 'Pago recibido')->count());
        $this->postJson("/api/envios/{$e->numero_rastreo}/pago")->assertStatus(422);
    }

    public function test_monto_moneda_o_estado_distintos_no_marcan_pagado(): void
    {
        $e = $this->envioConPago();
        $this->webhook(['amount_total' => 100])->assertOk();
        $this->webhook(['currency' => 'usd'])->assertOk();
        $this->webhook(['payment_status' => 'unpaid'])->assertOk();
        $this->assertSame(EstadoPago::Pendiente, $e->refresh()->estado_pago);
    }

    public function test_volver_a_pagar_reutiliza_la_sesion_abierta(): void
    {
        $e = $this->envioConPago();
        $url = "/api/envios/{$e->numero_rastreo}/pago";
        $this->postJson($url)->assertOk()->assertJson(['url' => 'https://checkout.stripe.com/prueba']);
        $this->assertSame(1, $e->pagos()->count());

        $this->sesiones['cs_prueba'] = 'vencida';
        $this->postJson($url)->assertOk()->assertJson(['url' => 'https://checkout.stripe.com/prueba1']);
        $this->assertSame(2, $e->pagos()->count());
    }

    public function test_no_cobra_de_nuevo_mientras_se_confirma_el_pago(): void
    {
        $e = $this->envioConPago();
        $this->sesiones['cs_prueba'] = 'completada';
        $this->postJson("/api/envios/{$e->numero_rastreo}/pago")->assertStatus(422);
        $this->actingAs($this->usuario(Rol::Contador))->postJson("/api/envios/{$e->numero_rastreo}/cobro", ['metodo' => 'efectivo'])->assertStatus(422);
        $this->assertSame(1, $e->pagos()->count());
        $this->assertSame(EstadoPago::Pendiente, $e->refresh()->estado_pago);
    }

    public function test_el_cobro_manual_cierra_la_sesion_en_linea(): void
    {
        $e = $this->envioConPago();
        $this->actingAs($this->usuario(Rol::Contador))->postJson("/api/envios/{$e->numero_rastreo}/cobro", ['metodo' => 'efectivo'])->assertNoContent();
        $this->assertSame('vencida', $this->sesiones['cs_prueba']);
        $this->assertSame(EstadoPago::Pagado, $e->refresh()->estado_pago);
    }

    public function test_cancelar_cierra_la_sesion_en_linea(): void
    {
        $e = $this->envioConPago();
        $this->actingAs($this->usuario(Rol::Administrador))->postJson("/api/envios/{$e->numero_rastreo}/estado", ['estado' => 'cancelado'])->assertNoContent();
        $this->assertSame('vencida', $this->sesiones['cs_prueba']);
        $this->assertSame(EstadoEnvio::Cancelado, $e->refresh()->estado);
        $this->actingAs($e->cliente)->postJson("/api/envios/{$e->numero_rastreo}/pago")->assertStatus(422);
    }

    public function test_no_cancela_mientras_se_confirma_el_pago_pero_si_despues(): void
    {
        $e = $this->envioConPago();
        $url = "/api/envios/{$e->numero_rastreo}/estado";
        $this->sesiones['cs_prueba'] = 'completada';
        $this->actingAs($this->usuario(Rol::Administrador))->postJson($url, ['estado' => 'cancelado'])->assertStatus(422);
        $this->assertSame(EstadoEnvio::Procesando, $e->refresh()->estado);

        $this->webhook()->assertOk();
        $this->postJson($url, ['estado' => 'cancelado'])->assertNoContent();
        $this->assertSame(EstadoPago::PorReembolsar, $e->refresh()->estado_pago);
    }

    public function test_confirma_el_pago_preguntando_a_la_pasarela(): void
    {
        $e = $this->envioConPago();
        $url = "/api/envios/{$e->numero_rastreo}";
        $this->postJson("$url/pago/confirmar")->assertNoContent();
        $this->assertSame(EstadoPago::Pendiente, $e->refresh()->estado_pago);

        $this->sesiones['cs_prueba'] = 'cobrada';
        $this->actingAs($this->usuario())->postJson("$url/pago/confirmar")->assertForbidden();
        // Aunque el cobro manual se rechace, el pago en línea queda guardado.
        $this->actingAs($this->usuario(Rol::Contador))->postJson("$url/cobro", ['metodo' => 'efectivo'])->assertStatus(422);
        $this->assertSame(EstadoPago::Pagado, $e->refresh()->estado_pago);
        $this->webhook()->assertOk();
        $this->assertSame(1, $e->eventos()->where('nota', 'Pago recibido')->count());
    }

    public function test_cancelar_un_envio_pagado_pide_reembolso_y_lo_registra(): void
    {
        $e = $this->envioConPago();
        $url = "/api/envios/{$e->numero_rastreo}";
        $this->sesiones['cs_prueba'] = 'cobrada';
        $admin = $this->usuario(Rol::Administrador);
        $this->actingAs($admin)->postJson("$url/estado", ['estado' => 'cancelado'])->assertNoContent();
        $this->getJson('/api/finanzas')->assertJsonPath('por_reembolsar.0.numero', $e->numero_rastreo);
        $this->getJson($url)->assertJsonPath('acciones.reembolsar', true)->assertJsonPath('acciones.cobrar', false);
        $this->actingAs($e->cliente)->postJson("$url/reembolso", ['referencia' => 'x'])->assertForbidden();
        $this->actingAs($admin)->postJson("$url/reembolso", ['referencia' => 're_1'])->assertNoContent();
        $this->postJson("$url/reembolso", ['referencia' => 're_1'])->assertStatus(422);
        $this->getJson('/api/finanzas')->assertJsonPath('resumen.balance', 0)->assertJsonPath('por_reembolsar', []);
    }

    public function test_solo_el_cliente_paga_su_envio(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario())->postJson("/api/envios/{$e->numero_rastreo}/pago")->assertForbidden();
    }

    public function test_cobro_manual_y_finanzas(): void
    {
        $e = Envio::factory()->create();
        $url = "/api/envios/{$e->numero_rastreo}/cobro";
        $this->actingAs($e->cliente)->postJson($url, ['metodo' => 'efectivo'])->assertForbidden();
        $contador = $this->usuario(Rol::Contador);
        $this->actingAs($contador)->postJson($url, ['metodo' => 'transferencia'])->assertJsonValidationErrors('referencia');
        $this->postJson($url, ['metodo' => 'efectivo', 'monto' => 1])->assertNoContent();
        $this->postJson($url, ['metodo' => 'efectivo'])->assertStatus(422);
        $this->assertSame(EstadoPago::Pagado, $e->refresh()->estado_pago);

        $hoy = now('America/Mexico_City');
        $this->postJson('/api/finanzas', ['tipo' => 'egreso', 'concepto' => 'Gasolina', 'categoria' => 'Combustible', 'monto' => 100.5, 'fecha' => $hoy->toDateString()])->assertCreated();
        $this->getJson('/api/finanzas')->assertOk()->assertJsonPath('resumen', ['envios' => 25000, 'otros_ingresos' => 0, 'gastos' => 10050, 'balance' => 14950]);
        $this->getJson('/api/finanzas?mes='.$hoy->copy()->startOfMonth()->subMonth()->format('Y-m'))->assertJsonPath('resumen.balance', 0);
        $this->actingAs($this->usuario(Rol::Bodeguista))->getJson('/api/finanzas')->assertForbidden();
        $this->postJson('/api/finanzas', [])->assertForbidden();
    }
}
