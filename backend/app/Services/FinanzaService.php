<?php

namespace App\Services;

use App\Enums\EstadoPago;
use App\Models\Envio;
use App\Models\Movimiento;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class FinanzaService
{
    private const ZONA = 'America/Mexico_City';

    /**
     * @param  string|null  $mes  Formato Y-m; el mes en curso si es null
     * @return array<string, mixed>
     */
    public function resumenMensual(?string $mes): array
    {
        $mes ??= now(self::ZONA)->format('Y-m');
        $inicio = Carbon::createFromFormat('!Y-m', $mes, self::ZONA);
        $fin = $inicio->copy()->addMonth();

        $envios = (int) Pago::query()->where('estado', EstadoPago::Pagado)
            ->where('pagado_en', '>=', $inicio->copy()->utc())->where('pagado_en', '<', $fin->copy()->utc())->sum('monto_centavos');
        $delMes = fn () => Movimiento::query()->where('fecha', '>=', $inicio->toDateString())->where('fecha', '<', $fin->toDateString());
        $totales = $delMes()->toBase()->selectRaw('tipo, sum(monto_centavos) as total')->groupBy('tipo')->pluck('total', 'tipo');
        $otros = (int) ($totales['ingreso'] ?? 0);
        $gastos = (int) ($totales['egreso'] ?? 0);

        return [
            'mes' => $mes,
            'resumen' => ['envios' => $envios, 'otros_ingresos' => $otros, 'gastos' => $gastos, 'balance' => $envios + $otros - $gastos],
            'por_reembolsar' => Envio::query()->where('estado_pago', EstadoPago::PorReembolsar)->oldest('updated_at')->limit(50)->get(['numero_rastreo', 'costo_centavos'])
                ->map(fn (Envio $e) => ['numero' => $e->numero_rastreo, 'costo_centavos' => $e->costo_centavos]),
            'movimientos' => $delMes()->latest('fecha')->latest('id')->limit(200)->get()->map(fn (Movimiento $m) => [
                ...$m->only(['id', 'tipo', 'concepto', 'categoria', 'monto_centavos']), 'fecha' => $m->fecha->toDateString(),
            ]),
        ];
    }

    /** @param array<string, mixed> $datos Datos ya validados por GuardarMovimientoRequest */
    public function registrarMovimiento(User $actor, array $datos): Movimiento
    {
        $movimiento = new Movimiento([...Arr::except($datos, 'monto'), 'monto_centavos' => (int) round((float) $datos['monto'] * 100)]);
        $movimiento->forceFill(['user_id' => $actor->id])->save();

        return $movimiento;
    }
}
