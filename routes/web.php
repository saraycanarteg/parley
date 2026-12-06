<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

// Catálogo de componentes base para copiar al armar pantallas
Route::view('/estilo', 'estilo')->name('estilo');
