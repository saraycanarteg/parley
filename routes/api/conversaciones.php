<?php

// Danny: chats individuales y grupos.
// Endpoints: POST /conversaciones, /grupos/*, GET /conversaciones/{id}

use App\Http\Controllers\Api\ConversacionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:jwt')->group(function () {
    Route::post('/conversaciones', [ConversacionController::class, 'abrirIndividual']);
    Route::get('/conversaciones/{conversacion}', [ConversacionController::class, 'ver'])->whereNumber('conversacion');

    Route::post('/grupos', [ConversacionController::class, 'crearGrupo']);
});
