<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Integrations\CalculadorDistancia;
use App\Integrations\ColaInmediata;
use App\Integrations\DistanciaLocationIq;
use App\Integrations\GeminiAgentPlatform;
use App\Integrations\ModeloLenguaje;
use App\Integrations\PasarelaPago;
use App\Integrations\PasarelaStripe;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CalculadorDistancia::class, fn () => new DistanciaLocationIq(config('services.locationiq.key')));
        $this->app->bind(ModeloLenguaje::class, fn () => new GeminiAgentPlatform(
            (string) config('asistente.proyecto'), config('asistente.region'), config('asistente.modelo'), config('asistente.tokens_respuesta'),
        ));
        $this->app->bind(PasarelaPago::class, fn () => new PasarelaStripe(config('services.stripe.secret')));
    }

    public function boot(): void
    {
        Queue::addConnector('inmediata', fn () => new class implements ConnectorInterface
        {
            /** @param array<string, mixed> $config */
            public function connect(array $config): ColaInmediata
            {
                return new ColaInmediata;
            }
        });

        // Detecta consultas N+1 y atributos inexistentes durante el desarrollo.
        Model::shouldBeStrict(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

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
        RateLimiter::for('asistente', fn (Request $r) => Limit::perMinute(6)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('cotizar', fn (Request $r) => Limit::perMinute(10)->by((string) $r->user()?->id));
    }
}
