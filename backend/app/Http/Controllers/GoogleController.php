<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as Redireccion;
use Throwable;

class GoogleController extends Controller
{
    public function redirigir(): Redireccion
    {
        abort_unless((bool) config('services.google.client_id'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $front = config('app.frontend_url');

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Falló el acceso con Google', ['tipo' => $e::class]);

            return redirect()->away("{$front}/entrar?error=google");
        }

        $datos = (array) ($google->user ?? []);
        $email = Str::lower((string) $google->getEmail());
        if ($email === '' || ! filter_var($datos['email_verified'] ?? $datos['verified_email'] ?? false, FILTER_VALIDATE_BOOL)) {
            return redirect()->away("{$front}/entrar?error=google");
        }

        $usuario = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first()
            ?? new User(['email' => $email, 'name' => Str::limit($google->getName() ?: 'Usuario', 100, '')]);

        if ($usuario->exists && $usuario->estado !== EstadoCuenta::Activo) {
            return redirect()->away("{$front}/entrar?error=cuenta");
        }

        if (! $usuario->exists) {
            $usuario->forceFill(['rol_id' => Rol::Cliente, 'estado' => EstadoCuenta::Activo, 'email_verified_at' => now()]);
        } elseif (! $usuario->hasVerifiedEmail() && $usuario->email === $email) {
            // Alguien pudo registrar este correo sin ser su dueño: su contraseña deja de servir.
            $usuario->forceFill(['password' => null, 'email_verified_at' => now()]);
        }
        $usuario->forceFill(['google_id' => $google->getId()])->save();

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->away("{$front}/panel");
    }
}
