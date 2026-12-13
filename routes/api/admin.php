<?php

// Danny: administración de usuarios y bitácora (rol ADMINISTRADOR).
// Endpoints: /admin/usuarios/*, GET /admin/eventos

use App\Http\Controllers\Api\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:jwt', 'rol:ADMINISTRADOR'])->prefix('admin')->group(function () {
    Route::get('/usuarios', [AdminController::class, 'usuarios']);
    Route::post('/usuarios/{usuario}/suspender', [AdminController::class, 'suspender'])->whereNumber('usuario');
    Route::post('/usuarios/{usuario}/reactivar', [AdminController::class, 'reactivar'])->whereNumber('usuario');

    Route::get('/eventos', [AdminController::class, 'eventos']);
});
