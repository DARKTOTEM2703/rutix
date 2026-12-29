<?php

namespace Tests\Unit;

use App\Models\Enums\EstadoEnvio;
use PHPUnit\Framework\TestCase;

class EstadoEnvioTest extends TestCase
{
    public function test_todo_estado_no_final_tiene_salida_y_puede_llegar_a_entregado(): void
    {
        foreach (EstadoEnvio::cases() as $inicio) {
            if ($inicio === EstadoEnvio::Cancelado) {
                continue;
            }
            $vistos = [$inicio];
            for ($i = 0; $i < count($vistos); $i++) {
                foreach ($vistos[$i]->siguientes() as $s) {
                    if (! in_array($s, $vistos, true)) {
                        $vistos[] = $s;
                    }
                }
            }
            $this->assertContains(EstadoEnvio::Entregado, $vistos, "{$inicio->value} es un callejón sin salida");
        }
    }

    public function test_traduce_los_estados_del_sistema_anterior(): void
    {
        $this->assertSame(EstadoEnvio::EnTransito, EstadoEnvio::desdeLegado('En tránsito'));
        $this->assertSame(EstadoEnvio::RecibidoBodega, EstadoEnvio::desdeLegado('Recibido bodega'));
        $this->expectException(\UnexpectedValueException::class);
        EstadoEnvio::desdeLegado('otro');
    }
}
