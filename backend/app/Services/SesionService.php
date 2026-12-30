<?php

namespace App\Services;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as UsuarioGoogle;

/** Acceso con contraseña o con Google. */
class SesionService
{
    public function __construct(private readonly CuentaService $cuentas) {}

    /** @throws ValidationException */
    public function entrar(string $email, string $password, ?string $ip): void
    {
        $email = Str::lower($email);
        // [máximo, segundos]. El tope por cuenta no depende de la IP, que podría venir falsificada.
        $limites = [
            "login:{$email}|{$ip}" => [5, 60],
            "login-ip:{$ip}" => [30, 60],
            "login-cuenta:{$email}" => [20, 900],
        ];

        foreach ($limites as $clave => [$maximo]) {
            if (RateLimiter::tooManyAttempts($clave, $maximo)) {
                throw ValidationException::withMessages([
                    'email' => 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.',
                ])->status(429);
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'estado' => EstadoCuenta::Activo->value])) {
            foreach ($limites as $clave => [, $segundos]) {
                RateLimiter::hit($clave, $segundos);
            }
            // Mismo mensaje exista o no la cuenta.
            throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
        }

        RateLimiter::clear("login:{$email}|{$ip}");
        RateLimiter::clear("login-cuenta:{$email}");
    }

    /**
     * Busca, vincula o crea la cuenta. Devuelve null si Google no verificó el correo.
     * Una cuenta no activa se devuelve sin modificar: quien llama debe rechazarla.
     */
    public function cuentaDeGoogle(UsuarioGoogle $google): ?User
    {
        $datos = (array) ($google->user ?? []);
        $email = Str::lower((string) $google->getEmail());
        if ($email === '' || ! filter_var($datos['email_verified'] ?? $datos['verified_email'] ?? false, FILTER_VALIDATE_BOOL)) {
            return null;
        }

        $usuario = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first()
            ?? new User(['email' => $email, 'name' => Str::limit($google->getName() ?: 'Usuario', 100, '')]);

        if ($usuario->exists && $usuario->estado !== EstadoCuenta::Activo) {
            return $usuario;
        }

        if (! $usuario->exists) {
            $usuario->forceFill(['rol_id' => Rol::Cliente, 'estado' => EstadoCuenta::Activo, 'email_verified_at' => now()]);
        } elseif (! $usuario->hasVerifiedEmail() && $usuario->email === $email) {
            // Alguien pudo registrar este correo sin ser su dueño: su contraseña deja de servir
            // y se cierran las sesiones que haya dejado abiertas.
            $usuario->forceFill(['password' => null, 'email_verified_at' => now()]);
            $this->cuentas->cerrarSesiones($usuario);
        }
        $usuario->forceFill(['google_id' => $google->getId()])->save();

        return $usuario;
    }
}
