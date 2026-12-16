<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

Route::view('/estilo', 'estilo')->name('estilo');

Route::view('/login', 'auth.login')->name('login');
Route::view('/registro', 'auth.registro')->name('registro');
Route::view('/auth/google/retorno', 'auth.google-retorno')->name('google.retorno');

Route::view('/perfil', 'perfil')->name('perfil');

Route::view('/chats', 'chats')->name('chats');

Route::view('/admin', 'admin')->name('admin');
