<?php

// Saray: mensajes, historial y búsqueda.
// Endpoints: POST /conversaciones/{id}/mensajes, GET /conversaciones, GET /conversaciones/{id}/mensajes, GET /mensajes/buscar

use App\Http\Controllers\Api\BandejaController;
use App\Http\Controllers\Api\MensajeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:jwt')->group(function () {
    Route::get('/conversaciones', [BandejaController::class, 'index']);

    // throttle:mensajes = 20 por segundo por X-Socket-ID (ver AppServiceProvider)
    Route::post('/conversaciones/{conversacion}/mensajes', [MensajeController::class, 'enviar'])
        ->whereNumber('conversacion')
        ->middleware('throttle:mensajes');

    Route::get('/conversaciones/{conversacion}/mensajes', [MensajeController::class, 'historial'])->whereNumber('conversacion');

    Route::get('/mensajes/buscar', [MensajeController::class, 'buscar']);
});
