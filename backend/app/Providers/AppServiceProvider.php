<?php

namespace App\Providers;

use App\Http\Policies\EnvioPolicy;
use App\Models\Enums\Rol;
use App\Models\Envio;
use App\Models\User;
use App\Services\Envios\CalculadorDistancia;
use App\Services\Envios\DistanciaLocationIq;
use App\Services\Pagos\PasarelaPago;
use App\Services\Pagos\PasarelaStripe;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CalculadorDistancia::class, fn () => new DistanciaLocationIq(config('services.locationiq.key')));
        $this->app->bind(PasarelaPago::class, fn () => new PasarelaStripe(config('services.stripe.secret')));
    }

    public function boot(): void
    {
        // Detecta consultas N+1 y atributos inexistentes durante el desarrollo.
        Model::shouldBeStrict(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        Gate::policy(Envio::class, EnvioPolicy::class);

        // Permisos con punto ("envios.crear") salen de la BD; el resto lo deciden las policies.
        Gate::before(function (User $user, string $habilidad): ?bool {
            if (! str_contains($habilidad, '.')) {
                return null;
            }

            return $user->esRol(Rol::SuperAdmin) || $user->tienePermiso($habilidad);
        });

        ResetPassword::createUrlUsing(fn (User $u, string $token) => config('app.frontend_url').'/restablecer?'.http_build_query(['token' => $token, 'email' => $u->email]));
        // Firma relativa: el enlace pasa por el dominio de la interfaz.
        VerifyEmail::createUrlUsing(fn (User $u) => config('app.frontend_url').URL::temporarySignedRoute(
            'verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->getEmailForVerification())], absolute: false,
        ));

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(180)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('correo', fn (Request $r) => Limit::perMinute(3)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('registro', fn (Request $r) => Limit::perMinute(5)->by((string) $r->ip()));
        RateLimiter::for('rastreo', fn (Request $r) => Limit::perMinute(30)->by((string) $r->ip()));
        RateLimiter::for('cotizar', fn (Request $r) => Limit::perMinute(10)->by((string) $r->user()?->id));
    }
}
