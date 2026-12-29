<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    /** También entrega la cookie XSRF-TOKEN que la interfaz necesita para escribir. */
    public function show(Request $request): JsonResponse
    {
        $usuario = $request->user();

        return response()->json([
            'usuario' => $usuario ? new UsuarioResource($usuario->loadMissing('repartidor')) : null,
            'google' => (bool) config('services.google.client_id'),
        ]);
    }

    public function store(Request $request): UsuarioResource
    {
        $datos = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = Str::lower($datos['email']);
        // [máximo, segundos]. El tope por cuenta no depende de la IP, que podría venir falsificada.
        $limites = [
            "login:{$email}|{$request->ip()}" => [5, 60],
            "login-ip:{$request->ip()}" => [30, 60],
            "login-cuenta:{$email}" => [20, 900],
        ];

        foreach ($limites as $clave => [$maximo]) {
            if (RateLimiter::tooManyAttempts($clave, $maximo)) {
                throw ValidationException::withMessages([
                    'email' => 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.',
                ])->status(429);
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $datos['password'], 'estado' => EstadoCuenta::Activo->value])) {
            foreach ($limites as $clave => [, $segundos]) {
                RateLimiter::hit($clave, $segundos);
            }
            // Mismo mensaje exista o no la cuenta.
            throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
        }

        RateLimiter::clear("login:{$email}|{$request->ip()}");
        RateLimiter::clear("login-cuenta:{$email}");
        $request->session()->regenerate();

        return new UsuarioResource($request->user()->load('repartidor'));
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
