<?php

namespace Tests\Feature;

use App\Integrations\DistanciaLocationIq;
use App\Services\CupoDistancias;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CupoDistanciasTest extends TestCase
{
    public function test_al_llegar_al_tope_no_consulta_y_la_cache_no_gasta_cupo(): void
    {
        Http::fake([
            'us1.locationiq.com/*' => Http::response([['lat' => '20.9', 'lon' => '-89.6']]),
            'router.project-osrm.org/*' => Http::response(['routes' => [['distance' => 5000]]]),
        ]);
        config(['envios.consultas_distancia.usuario' => 1]);
        $distancias = new DistanciaLocationIq('clave-de-prueba', new CupoDistancias);
        $this->actingAs($this->usuario());

        $this->assertSame(5.0, $distancias->kilometros('Calle 1', 'Calle 2'));
        $this->assertSame(5.0, $distancias->kilometros('Calle 1', 'Calle 2'));
        $this->assertNull($distancias->kilometros('Calle 1', 'Calle 3'));
        Http::assertSentCount(3);

        $this->actingAs($this->usuario());
        $this->assertSame(5.0, $distancias->kilometros('Calle 1', 'Calle 3'));
    }

    public function test_los_topes_por_ip_y_total_alcanzan_a_cuentas_distintas(): void
    {
        foreach (['ip', 'total'] as $tipo) {
            cache()->flush();
            config(['envios.consultas_distancia' => ['usuario' => 9, 'ip' => 9, 'total' => 9, $tipo => 1]]);
            $cupo = new CupoDistancias;
            $this->actingAs($this->usuario());
            $this->assertTrue($cupo->consumir(), $tipo);
            $this->actingAs($this->usuario());
            $this->assertFalse($cupo->consumir(), $tipo);
        }
    }
}
