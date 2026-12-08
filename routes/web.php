<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

// Catálogo de componentes base para copiar al armar pantallas
Route::view('/estilo', 'estilo')->name('estilo');

// Dome: pantallas de acceso. Los formularios llaman a la API desde resources/js/auth.js
Route::view('/login', 'auth.login')->name('login');
Route::view('/registro', 'auth.registro')->name('registro');
