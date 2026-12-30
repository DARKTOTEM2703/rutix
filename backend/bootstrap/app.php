<?php

use App\Middleware\CabecerasSeguridad;
use App\Middleware\CuentaActiva;
use App\Middleware\IdentificarEmpresa;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(CabecerasSeguridad::class);
        // Antes de la sesión: cada empresa guarda las suyas en su esquema.
        $middleware->append(IdentificarEmpresa::class);
        $middleware->appendToGroup('web', CuentaActiva::class);
        $middleware->redirectGuestsTo(fn () => config('app.frontend_url').'/entrar');
        $middleware->redirectUsersTo(fn () => config('app.frontend_url').'/panel');
        // Next.js reenvía las peticiones; solo se confía en los proxies declarados.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))));
        // Stripe no envía token CSRF; el webhook se autentica con su firma.
        $middleware->preventRequestForgery(except: ['webhooks/stripe']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sin nombres de clases internas en la respuesta.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*') && $e->getPrevious() instanceof ModelNotFoundException
            ? response()->json(['message' => 'No encontramos lo que buscas.'], 404) : null);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
