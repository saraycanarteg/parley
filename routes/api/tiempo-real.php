<?php

use App\Http\Controllers\Api\EstadoController;
use App\Http\Controllers\Api\PresenciaController;
use App\Http\Controllers\Api\SincronizacionController;
use Illuminate\Support\Facades\Route;

// Jeancarlo: presencia, estados de entrega y lectura, y sincronización.
// Endpoints: GET /presencia, POST /conversaciones/{id}/entregado, POST /conversaciones/{id}/leido, GET /sync

Route::middleware('auth:jwt')->group(function () {
    Route::get('/presencia', [PresenciaController::class, 'index']);

    Route::post('/conversaciones/{conversacion}/entregado', [EstadoController::class, 'entregado'])->whereNumber('conversacion');
    Route::post('/conversaciones/{conversacion}/leido', [EstadoController::class, 'leido'])->whereNumber('conversacion');

    Route::get('/sync', [SincronizacionController::class, 'index']);
});
