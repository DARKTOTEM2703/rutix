<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** La IP del visitante decide los límites de intentos: solo se acepta de un proxy declarado. */
class ProxyTest extends TestCase
{
    public function test_solo_un_proxy_de_la_configuracion_puede_informar_la_ip(): void
    {
        config(['app.proxies' => '10.0.0.1, 10.0.0.2']);
        (new AppServiceProvider($this->app))->boot();
        Route::get('/prueba-ip', fn (Request $r) => $r->ip());

        $desde = fn (string $origen) => $this->withServerVariables(['REMOTE_ADDR' => $origen])
            ->get('/prueba-ip', ['X-Forwarded-For' => '203.0.113.7'])->getContent();

        $this->assertSame('203.0.113.7', $desde('10.0.0.2'));
        $this->assertSame('192.0.2.1', $desde('192.0.2.1'));
    }
}
