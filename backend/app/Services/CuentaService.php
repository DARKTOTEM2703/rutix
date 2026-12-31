<?php

namespace App\Services;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Alta de cuentas, verificación de correo y recuperación de contraseña. */
class CuentaService
{
    /** @param array<string, mixed> $datos Datos ya validados por RegistroRequest */
    public function registrar(array $datos): User
    {
        $usuario = DB::transaction(function () use ($datos) {
            $esRepartidor = $datos['tipo'] === 'repartidor';
            $usuario = new User(Arr::only($datos, ['name', 'email', 'password']));
            $usuario->forceFill(['rol_id' => $esRepartidor ? Rol::Repartidor : Rol::Cliente, 'estado' => EstadoCuenta::Activo])->save();

            if ($esRepartidor) {
                // Puede entrar, pero no opera envíos hasta que un administrador lo apruebe.
                $perfil = new Repartidor(Arr::only($datos, ['telefono', 'vehiculo', 'placa']));
                $perfil->forceFill(['user_id' => $usuario->id, 'estado' => EstadoCuenta::Pendiente])->save();
            }

            return $usuario;
        });

        event(new Registered($usuario));

        return $usuario;
    }

    public function reenviarVerificacion(User $usuario): void
    {
        if (! $usuario->hasVerifiedEmail()) {
            $usuario->sendEmailVerificationNotification();
        }
    }

    /** Devuelve false si el enlace no corresponde al correo actual de la cuenta. */
    public function verificarCorreo(int $id, string $hash): bool
    {
        $usuario = User::query()->findOrFail($id);
        if (! hash_equals(sha1($usuario->getEmailForVerification()), $hash)) {
            return false;
        }
        $usuario->markEmailAsVerified();

        return true;
    }

    public function enviarEnlaceContrasena(string $email): void
    {
        Password::sendResetLink(['email' => Str::lower($email), 'estado' => EstadoCuenta::Activo->value]);
    }

    /**
     * Devuelve false si el enlace no es válido o ya venció.
     *
     * @param  array<string, mixed>  $datos  Datos ya validados por RestablecerContrasenaRequest
     */
    public function restablecerContrasena(array $datos): bool
    {
        $resultado = Password::reset([...$datos, 'email' => Str::lower($datos['email'])], function (User $usuario, string $password) {
            $this->guardarContrasena($usuario, $password);
            // Quien recupera la cuenta no hereda el bloqueo por intentos ajenos.
            RateLimiter::clear('login-cuenta:'.Str::lower($usuario->email));
        });

        return $resultado === Password::PASSWORD_RESET;
    }

    /** @param array<string, mixed> $datos Datos ya validados por ActualizarPerfilRequest */
    public function actualizarPerfil(User $usuario, array $datos): void
    {
        $usuario->repartidor ? $usuario->repartidor->update($datos) : $usuario->update($datos);
    }

    /** Cierra las demás sesiones de la cuenta; quien llama debe renovar la actual. */
    public function cambiarContrasena(User $usuario, string $password): void
    {
        $this->guardarContrasena($usuario, $password);
    }

    private function guardarContrasena(User $usuario, string $password): void
    {
        $usuario->forceFill(['password' => $password])->save();
        // Quien conocía la contraseña anterior pierde sus sesiones abiertas.
        $this->cerrarSesiones($usuario);
    }

    public function cerrarSesiones(User $usuario): void
    {
        $usuario->forceFill(['remember_token' => Str::random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $usuario->id)->delete();
        }
    }
}
