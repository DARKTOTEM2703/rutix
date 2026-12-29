<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Http\Resources\UsuarioResource;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\Validation\ValidationException;

/** Alta de cuentas, verificación de correo y recuperación de contraseña. */
class CuentaController extends Controller
{
    public function registrar(Request $request): JsonResponse
    {
        $request->merge(['email' => Str::lower((string) $request->string('email'))]);
        $repartidor = Rule::requiredIf($request->input('tipo') === 'repartidor');
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(['cliente', 'repartidor'])],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', ReglaPassword::defaults()],
            'telefono' => [$repartidor, 'nullable', 'string', 'max:20'],
            'vehiculo' => [$repartidor, 'nullable', 'string', 'max:50'],
            'placa' => [$repartidor, 'nullable', 'string', 'max:20'],
        ]);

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
        Auth::login($usuario);
        $request->session()->regenerate();

        return (new UsuarioResource($usuario->load('repartidor')))->response()->setStatusCode(201);
    }

    public function reenviarVerificacion(Request $request): Response
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->noContent();
    }

    public function verificar(int $id, string $hash): RedirectResponse
    {
        $usuario = User::query()->findOrFail($id);
        abort_unless(hash_equals(sha1($usuario->getEmailForVerification()), $hash), 403);
        $usuario->markEmailAsVerified();

        return redirect()->away(config('app.frontend_url').'/panel?correo=verificado');
    }

    public function olvidada(Request $request): JsonResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => Str::lower($datos['email']), 'estado' => EstadoCuenta::Activo->value]);

        // Misma respuesta exista o no la cuenta.
        return response()->json(['message' => 'Si la cuenta existe, enviamos un enlace al correo.']);
    }

    public function restablecer(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaPassword::defaults()],
        ]);

        $resultado = Password::reset([...$datos, 'email' => Str::lower($datos['email'])], function (User $usuario, string $password) {
            $usuario->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            // Quien conocía la contraseña anterior pierde sus sesiones abiertas.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $usuario->id)->delete();
            }
        });

        if ($resultado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ya venció. Solicita otro.']);
        }

        return response()->json(['message' => 'Contraseña actualizada.']);
    }
}
