<?php

use App\Http\Controllers\Api\PresenciaController;
use Illuminate\Support\Facades\Route;

// Jeancarlo: presencia, estados de entrega y lectura, y sincronización.
// Endpoints: GET /presencia, POST /conversaciones/{id}/entregado, POST /conversaciones/{id}/leido, GET /sync

Route::middleware('auth:jwt')->group(function () {
    Route::get('/presencia', [PresenciaController::class, 'index']);
});
