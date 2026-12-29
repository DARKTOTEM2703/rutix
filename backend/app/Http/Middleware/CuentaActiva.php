<?php

namespace App\Http\Middleware;

use App\Models\Enums\EstadoCuenta;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Suspender una cuenta surte efecto de inmediato, no al siguiente inicio de sesión. */
class CuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->estado !== EstadoCuenta::Activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'La cuenta no está activa.'], 401);
        }

        return $next($request);
    }
}
