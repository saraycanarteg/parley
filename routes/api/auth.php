<?php

// Dome: registro, login, tokens, Google, perfil y búsqueda de usuarios.
// Endpoints: /auth/*, /perfil, /usuarios

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GoogleController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/registro', [AuthController::class, 'registro']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Sin auth:jwt: se usan justo cuando el token de acceso ya venció. El token de refresco es la credencial.
Route::post('/auth/refresh', [AuthController::class, 'refresh']);
Route::post('/auth/logout', [AuthController::class, 'logout']);

// Google: el navegador las visita (no son llamadas fetch). El callback es la URL de retorno que se
// registró en Google Cloud Console.
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

Route::middleware('auth:jwt')->group(function () {
    Route::get('/perfil', [PerfilController::class, 'mostrar']);
    Route::put('/perfil', [PerfilController::class, 'actualizar']);
    Route::post('/perfil/foto', [PerfilController::class, 'foto']);

    Route::get('/usuarios', [UsuarioController::class, 'buscar']);
});
