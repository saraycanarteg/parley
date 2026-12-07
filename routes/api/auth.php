<?php

// Dome: registro, login, tokens, Google, perfil y búsqueda de usuarios.
// Endpoints: /auth/*, /perfil, /usuarios

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/registro', [AuthController::class, 'registro']);
Route::post('/auth/login', [AuthController::class, 'login']);
