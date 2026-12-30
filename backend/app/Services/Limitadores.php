<?php

namespace App\Services;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Los límites de peticiones se vuelven a registrar al cambiar de empresa: guardan su contador en su esquema. */
class Limitadores
{
    public static function registrar(): void
    {
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(180)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('correo', fn (Request $r) => Limit::perMinute(3)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('registro', fn (Request $r) => Limit::perMinute(5)->by((string) $r->ip()));
        RateLimiter::for('rastreo', fn (Request $r) => Limit::perMinute(30)->by((string) $r->ip()));
        RateLimiter::for('asistente', fn (Request $r) => Limit::perMinute(6)->by((string) ($r->user()->id ?? $r->ip())));
        RateLimiter::for('cotizar', fn (Request $r) => Limit::perMinute(10)->by((string) $r->user()?->id));
    }
}
