<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\CuentaActiva;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(CabecerasSeguridad::class);
        $middleware->appendToGroup('web', CuentaActiva::class);
        $middleware->redirectGuestsTo(fn () => config('app.frontend_url').'/entrar');
        $middleware->redirectUsersTo(fn () => config('app.frontend_url').'/panel');
        // Next.js reenvía las peticiones; solo se confía en los proxies declarados.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))));
        // Stripe no envía token CSRF; el webhook se autentica con su firma.
        $middleware->preventRequestForgery(except: ['webhooks/stripe']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
