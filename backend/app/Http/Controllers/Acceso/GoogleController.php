<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Models\Enums\EstadoCuenta;
use App\Services\Acceso\SesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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

    public function callback(Request $request, SesionService $sesiones): RedirectResponse
    {
        $front = config('app.frontend_url');

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Falló el acceso con Google', ['tipo' => $e::class]);

            return redirect()->away("{$front}/entrar?error=google");
        }

        $usuario = $sesiones->cuentaDeGoogle($google);
        if (! $usuario) {
            return redirect()->away("{$front}/entrar?error=google");
        }
        if ($usuario->estado !== EstadoCuenta::Activo) {
            return redirect()->away("{$front}/entrar?error=cuenta");
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->away("{$front}/panel");
    }
}
