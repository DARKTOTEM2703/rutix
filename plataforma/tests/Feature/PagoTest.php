<?php

namespace Tests\Feature;

use App\Contratos\PasarelaPago;
use App\Enums\EstadoPago;
use App\Models\Envio;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PagoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.webhook_secret' => 'secreto-de-prueba']);
        $this->app->instance(PasarelaPago::class, new class implements PasarelaPago
        {
            public function crearSesion(Envio $envio): array
            {
                return ['id' => 'cs_prueba', 'url' => 'https://checkout.stripe.com/prueba'];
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
        $this->actingAs($e->cliente)->post("/envios/{$e->numero_rastreo}/pago", ['amount' => 1])->assertRedirect('https://checkout.stripe.com/prueba');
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
        $this->post("/envios/{$e->numero_rastreo}/pago")->assertSessionHasErrors('operacion');
    }

    public function test_monto_moneda_o_estado_distintos_no_marcan_pagado(): void
    {
        $e = $this->envioConPago();
        $this->webhook(['amount_total' => 100])->assertOk();
        $this->webhook(['currency' => 'usd'])->assertOk();
        $this->webhook(['payment_status' => 'unpaid'])->assertOk();
        $this->assertSame(EstadoPago::Pendiente, $e->refresh()->estado_pago);
    }

    public function test_solo_el_cliente_paga_su_envio(): void
    {
        $e = Envio::factory()->create();
        $this->actingAs($this->usuario())->post("/envios/{$e->numero_rastreo}/pago")->assertForbidden();
    }
}
