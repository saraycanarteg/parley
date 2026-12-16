<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

// Catálogo de componentes base para copiar al armar pantallas
Route::view('/estilo', 'estilo')->name('estilo');

// Dome: pantallas de acceso. Los formularios llaman a la API desde resources/js/auth.js
Route::view('/login', 'auth.login')->name('login');
Route::view('/registro', 'auth.registro')->name('registro');
// Adonde vuelve el navegador después de entrar con Google (ver GoogleController)
Route::view('/auth/google/retorno', 'auth.google-retorno')->name('google.retorno');

// Dome: perfil y buscador de usuarios. La sesión vive en el navegador (JWT), así que perfil.js
// lleva a /login si no hay.
Route::view('/perfil', 'perfil')->name('perfil');

// Saray: pantalla principal con la lista de chats y el chat abierto. Como el perfil, la sesión
// vive en el navegador (JWT): chat.js lleva a /login si no hay.
Route::view('/chats', 'chats')->name('chats');

// Danny: administración de usuarios y bitácora. Como las demás, la sesión vive en el navegador (JWT):
// admin.js lleva a /login sin sesión y a /chats si no es administrador; la API exige el rol.
Route::view('/admin', 'admin')->name('admin');
