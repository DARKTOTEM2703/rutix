<?php

use App\Http\Controllers\EnvioController;
use App\Http\Controllers\OperacionEnvioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\RastreoController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RastreoController::class, 'inicio'])->name('inicio');
Route::get('rastreo', [RastreoController::class, 'show'])->middleware('throttle:rastreo')->name('rastreo');
Route::post('webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

Route::middleware('guest')->group(function () {
    Route::get('entrar', [SesionController::class, 'create'])->name('login');
    Route::post('entrar', [SesionController::class, 'store']);
    Route::get('registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('registro', [RegistroController::class, 'store'])->middleware('throttle:registro');
});

Route::middleware('auth')->group(function () {
    Route::post('salir', [SesionController::class, 'destroy'])->name('logout');
    Route::get('panel', PanelController::class)->name('dashboard');

    Route::get('envios', [EnvioController::class, 'index'])->name('envios.index');
    Route::get('envios/nuevo', [EnvioController::class, 'create'])->name('envios.create');
    Route::post('envios', [EnvioController::class, 'store'])->middleware('throttle:cotizar')->name('envios.store');
    Route::post('envios/cotizar', [EnvioController::class, 'cotizar'])->middleware('throttle:cotizar')->name('envios.cotizar');
    Route::get('envios/{envio}', [EnvioController::class, 'show'])->name('envios.show');
    Route::get('envios/{envio}/imagen', [EnvioController::class, 'imagen'])->name('envios.imagen');

    Route::post('envios/{envio}/pago', [OperacionEnvioController::class, 'pagar'])->name('envios.pagar');
    Route::post('envios/{envio}/estado', [OperacionEnvioController::class, 'estado'])->name('envios.estado');
    Route::post('envios/{envio}/repartidor', [OperacionEnvioController::class, 'asignar'])->name('envios.asignar');
    Route::post('envios/{envio}/entrega', [OperacionEnvioController::class, 'entregar'])->name('envios.entregar');
    Route::put('envios/{envio}/ubicacion', [OperacionEnvioController::class, 'ubicar'])->name('envios.ubicar');

    Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::post('usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])->name('usuarios.estado');
});
