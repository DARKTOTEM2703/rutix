<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Models\Envio;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __invoke(Request $request): View
    {
        $conteos = Envio::query()->visiblesPara($request->user())
            ->toBase()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        $ingresosMes = $request->user()->can('finanzas.ver_reportes')
            ? (int) Pago::query()->where('estado', EstadoPago::Pagado)->where('pagado_en', '>=', now()->startOfMonth())->sum('monto_centavos')
            : null;

        return view('panel', ['conteos' => $conteos, 'estados' => EstadoEnvio::cases(), 'ingresosMes' => $ingresosMes]);
    }
}
