<?php

namespace App\Providers;

use App\Contratos\CalculadorDistancia;
use App\Contratos\PasarelaPago;
use App\Enums\Rol;
use App\Models\User;
use App\Servicios\DistanciaLocationIq;
use App\Servicios\PasarelaStripe;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // Permisos con punto ("envios.crear") salen de la BD; el resto lo deciden las policies.
        Gate::before(function (User $user, string $habilidad): ?bool {
            if (! str_contains($habilidad, '.')) {
                return null;
            }

            return $user->esRol(Rol::SuperAdmin) || $user->tienePermiso($habilidad);
        });

        RateLimiter::for('registro', fn (Request $r) => Limit::perMinute(5)->by((string) $r->ip()));
        RateLimiter::for('rastreo', fn (Request $r) => Limit::perMinute(30)->by((string) $r->ip()));
        RateLimiter::for('cotizar', fn (Request $r) => Limit::perMinute(10)->by((string) $r->user()?->id));
    }
}
