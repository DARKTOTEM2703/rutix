<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\RegistroRequest;
use App\Http\Requests\Acceso\RestablecerContrasenaRequest;
use App\Http\Requests\Acceso\SolicitarContrasenaRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\Acceso\CuentaService;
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

    public function verificar(int $id, string $hash): RedirectResponse
    {
        abort_unless($this->cuentas->verificarCorreo($id, $hash), 403);

        return redirect()->away(config('app.frontend_url').'/panel?correo=verificado');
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
