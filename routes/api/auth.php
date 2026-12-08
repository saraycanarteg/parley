<?php

// Dome: registro, login, tokens, Google, perfil y búsqueda de usuarios.
// Endpoints: /auth/*, /perfil, /usuarios

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/registro', [AuthController::class, 'registro']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:jwt')->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'buscar']);
});
