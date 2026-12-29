<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPago;
use App\Models\Movimiento;
use App\Models\Pago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FinanzaController extends Controller
{
    private const ZONA = 'America/Mexico_City';

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('finanzas.ver_movimientos');
        $mes = $request->validate(['mes' => ['nullable', 'date_format:Y-m']])['mes'] ?? now(self::ZONA)->format('Y-m');
        $inicio = Carbon::createFromFormat('!Y-m', $mes, self::ZONA);
        $fin = $inicio->copy()->addMonth();

        $envios = (int) Pago::query()->where('estado', EstadoPago::Pagado)
            ->where('pagado_en', '>=', $inicio->copy()->utc())->where('pagado_en', '<', $fin->copy()->utc())->sum('monto_centavos');
        $delMes = fn () => Movimiento::query()->where('fecha', '>=', $inicio->toDateString())->where('fecha', '<', $fin->toDateString());
        $totales = $delMes()->toBase()->selectRaw('tipo, sum(monto_centavos) as total')->groupBy('tipo')->pluck('total', 'tipo');
        $otros = (int) ($totales['ingreso'] ?? 0);
        $gastos = (int) ($totales['egreso'] ?? 0);

        return response()->json([
            'mes' => $mes,
            'resumen' => ['envios' => $envios, 'otros_ingresos' => $otros, 'gastos' => $gastos, 'balance' => $envios + $otros - $gastos],
            'movimientos' => $delMes()->latest('fecha')->latest('id')->limit(200)->get()->map(fn (Movimiento $m) => [
                ...$m->only(['id', 'tipo', 'concepto', 'categoria', 'monto_centavos']), 'fecha' => $m->fecha->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('finanzas.registrar_pagos');
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(['ingreso', 'egreso'])],
            'concepto' => ['required', 'string', 'max:255'],
            'categoria' => ['required', 'string', 'max:100'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);
        $movimiento = new Movimiento([...Arr::except($datos, 'monto'), 'monto_centavos' => (int) round((float) $datos['monto'] * 100)]);
        $movimiento->forceFill(['user_id' => $request->user()->id])->save();

        return response()->json(['id' => $movimiento->id], 201);
    }
}
