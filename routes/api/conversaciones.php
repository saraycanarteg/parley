<?php

// Danny: chats individuales y grupos.
// Endpoints: POST /conversaciones, /grupos/*, GET /conversaciones/{id}

use App\Http\Controllers\Api\ConversacionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:jwt')->group(function () {
    Route::post('/conversaciones', [ConversacionController::class, 'abrirIndividual']);
    Route::get('/conversaciones/{conversacion}', [ConversacionController::class, 'ver'])->whereNumber('conversacion');

    Route::post('/grupos', [ConversacionController::class, 'crearGrupo']);
    Route::post('/grupos/{grupo}/participantes', [ConversacionController::class, 'agregarParticipantes'])->whereNumber('grupo');
    Route::delete('/grupos/{grupo}/participantes', [ConversacionController::class, 'retirarParticipante'])->whereNumber('grupo');
    Route::post('/grupos/{grupo}/salir', [ConversacionController::class, 'salir'])->whereNumber('grupo');
});
