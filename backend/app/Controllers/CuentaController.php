<?php

namespace App\Controllers;

use App\Requests\ActualizarPerfilRequest;
use App\Requests\CambiarContrasenaRequest;
use App\Requests\RegistroRequest;
use App\Requests\RestablecerContrasenaRequest;
use App\Requests\SolicitarContrasenaRequest;
use App\Resources\UsuarioResource;
use App\Services\CuentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Alta de cuentas, verificación de correo y recuperación de contraseña. */
class CuentaController extends Controller
{
    public function __construct(private readonly CuentaService $cuentas) {}

    public function registrar(RegistroRequest $request): JsonResponse
    {
        $usuario = $this->cuentas->registrar($request->validated());
        Auth::login($usuario);
        $request->session()->regenerate();

        return (new UsuarioResource($usuario->load('repartidor')))->response()->setStatusCode(201);
    }

    public function reenviarVerificacion(Request $request): Response
    {
        $this->cuentas->reenviarVerificacion($request->user());

        return response()->noContent();
    }

    /** El enlace solo confirma con la sesión de esa misma cuenta: abrirlo sin ella no cambia nada. */
    public function verificar(Request $request, int $id, string $hash): RedirectResponse
    {
        if (! $request->user()) {
            // La interfaz regresa a este enlace después de entrar.
            return redirect()->away(config('app.frontend_url').'/entrar?'.http_build_query(['volver' => $request->getRequestUri()]));
        }
        abort_unless($request->user()->id === $id, 403);
        abort_unless($this->cuentas->verificarCorreo($id, $hash), 403);

        return redirect()->away(config('app.frontend_url').'/panel?correo=verificado');
    }

    public function perfil(ActualizarPerfilRequest $request): Response
    {
        $this->cuentas->actualizarPerfil($request->user(), $request->validated());

        return response()->noContent();
    }

    public function contrasena(CambiarContrasenaRequest $request): Response
    {
        $this->cuentas->cambiarContrasena($request->user(), $request->validated('password'));
        // La sesión actual se borró con las demás: se crea otra para no sacar al usuario.
        $request->session()->regenerate(destroy: true);

        return response()->noContent();
    }

    public function olvidada(SolicitarContrasenaRequest $request): JsonResponse
    {
        $this->cuentas->enviarEnlaceContrasena($request->validated('email'));

        // Misma respuesta exista o no la cuenta.
        return response()->json(['message' => 'Si la cuenta existe, enviamos un enlace al correo.']);
    }

    public function restablecer(RestablecerContrasenaRequest $request): JsonResponse
    {
        if (! $this->cuentas->restablecerContrasena($request->validated())) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ya venció. Solicita otro.']);
        }

        return response()->json(['message' => 'Contraseña actualizada.']);
    }
}
