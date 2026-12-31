<?php

use App\Controllers\AsistenteController;
use App\Controllers\CuentaController;
use App\Controllers\EmpresaController;
use App\Controllers\EnvioController;
use App\Controllers\ExpedienteController;
use App\Controllers\FinanzaController;
use App\Controllers\GoogleController;
use App\Controllers\NotificacionController;
use App\Controllers\OperacionEnvioController;
use App\Controllers\PagoController;
use App\Controllers\PanelController;
use App\Controllers\RastreoController;
use App\Controllers\RutaController;
use App\Controllers\SesionController;
use App\Controllers\StripeWebhookController;
use App\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Un identificador no numérico o fuera de rango debe dar 404, no un error de la base.
Route::pattern('usuario', '[0-9]{1,18}');

Route::post('webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

// API de la interfaz. Usa el grupo `web` a propósito: sesión en cookie HttpOnly y protección CSRF,
// sin tokens guardados en el navegador. Next.js la publica bajo su mismo dominio.
Route::prefix('api')->middleware('throttle:api')->group(function () {
    Route::get('sesion', [SesionController::class, 'show'])->name('sesion.ver');
    Route::post('asistente', AsistenteController::class)->middleware('throttle:asistente')->name('asistente');
    Route::get('marca/logo', [EmpresaController::class, 'logo'])->name('marca.logo');
    Route::get('rastreo/{numero}', RastreoController::class)->where('numero', '[A-Za-z0-9-]{3,20}')->middleware('throttle:rastreo')->name('rastreo');
    Route::get('correo/verificar/{id}/{hash}', [CuentaController::class, 'verificar'])->whereNumber('id')->middleware('signed:relative')->name('verification.verify');

    Route::middleware('guest')->group(function () {
        Route::post('sesion', [SesionController::class, 'store'])->name('login');
        Route::post('registro', [CuentaController::class, 'registrar'])->middleware('throttle:registro')->name('registro');
        Route::post('contrasena/olvidada', [CuentaController::class, 'olvidada'])->middleware('throttle:correo')->name('password.email');
        Route::post('contrasena/restablecer', [CuentaController::class, 'restablecer'])->middleware('throttle:registro')->name('password.reset');
        Route::get('auth/google', [GoogleController::class, 'redirigir'])->name('google');
        Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    });

    Route::middleware('auth')->group(function () {
        Route::delete('sesion', [SesionController::class, 'destroy']);
        Route::post('correo/reenviar', [CuentaController::class, 'reenviarVerificacion'])->middleware('throttle:correo');
        Route::put('perfil', [CuentaController::class, 'perfil']);
        Route::put('perfil/contrasena', [CuentaController::class, 'contrasena'])->middleware('throttle:registro');
        Route::get('panel', PanelController::class);
        Route::get('avisos', [NotificacionController::class, 'index']);
        Route::post('avisos/leer', [NotificacionController::class, 'leer']);

        Route::get('ruta', RutaController::class);
        Route::get('envios', [EnvioController::class, 'index']);
        // Correo verificado: evita usar el sistema para mandar mensajes a terceros.
        Route::middleware(['verified', 'throttle:cotizar'])->group(function () {
            Route::post('envios', [EnvioController::class, 'store']);
            Route::post('envios/cotizar', [EnvioController::class, 'cotizar']);
        });
        Route::get('envios/{envio}', [EnvioController::class, 'show']);
        Route::get('envios/{envio}/imagen', [EnvioController::class, 'imagen']);
        Route::post('envios/{envio}/pago', [PagoController::class, 'pagar']);
        Route::post('envios/{envio}/pago/confirmar', [PagoController::class, 'confirmar']);
        Route::post('envios/{envio}/reembolso', [PagoController::class, 'reembolsar']);
        Route::post('envios/{envio}/pin', [OperacionEnvioController::class, 'reenviarPin'])->middleware('throttle:correo');
        Route::post('envios/{envio}/cobro', [PagoController::class, 'cobrar']);
        Route::post('envios/{envio}/estado', [OperacionEnvioController::class, 'estado']);
        Route::post('envios/{envio}/repartidor', [OperacionEnvioController::class, 'asignar']);
        Route::post('envios/{envio}/entrega', [OperacionEnvioController::class, 'entregar']);
        Route::put('envios/{envio}/ubicacion', [OperacionEnvioController::class, 'ubicar']);

        Route::get('usuarios', [UsuarioController::class, 'index']);
        Route::post('usuarios/{usuario}/estado', [UsuarioController::class, 'estado']);
        Route::get('usuarios/{usuario}/expediente', [ExpedienteController::class, 'show']);
        Route::post('usuarios/{usuario}/expediente/devolver', [ExpedienteController::class, 'devolver']);
        Route::get('usuarios/{usuario}/documentos/{documento}', [ExpedienteController::class, 'documento']);
        Route::get('expediente', [ExpedienteController::class, 'propio']);
        Route::post('expediente', [ExpedienteController::class, 'store'])->middleware('throttle:cotizar');
        Route::get('empresa', [EmpresaController::class, 'show']);
        Route::post('empresa', [EmpresaController::class, 'update']);
        Route::get('finanzas', [FinanzaController::class, 'index']);
        Route::post('finanzas', [FinanzaController::class, 'store']);
    });
});
