<?php

namespace App\Http\Controllers;

use App\Models\Envio;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Público: muestra estados y fechas, nunca datos personales ni ubicación. */
class RastreoController extends Controller
{
    public function inicio(): View
    {
        return view('inicio');
    }

    public function show(Request $request): View
    {
        $numero = strtoupper(trim($request->validate(['numero' => ['required', 'string', 'max:20']])['numero']));
        $envio = Envio::query()
            ->select(['id', 'numero_rastreo', 'estado'])
            ->with('eventos:id,envio_id,estado,created_at')
            ->where('numero_rastreo', $numero)
            ->first();

        return view('inicio', ['numero' => $numero, 'envio' => $envio]);
    }
}
