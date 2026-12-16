{{-- Perfil y buscador de usuarios. Conserva los formularios y selectores de perfil.js. --}}
@extends('layouts.app')

@section('titulo', 'Mi perfil')
@section('clase-body', 'bg-papel')

@php
    $colores = [
        'limon' => ['Limón', 'bg-limon'],
        'rosa' => ['Rosa', 'bg-rosa'],
        'menta' => ['Menta', 'bg-menta'],
        'cielo' => ['Cielo', 'bg-cielo'],
    ];
@endphp

@section('contenido')
<div id="pantalla-perfil" class="flex min-h-dvh w-full flex-col bg-papel">
    <header class="w-full shrink-0 border-b border-borde bg-papel">
        <div class="mx-auto flex h-14 w-full max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="{{ route('inicio') }}" class="flex items-center gap-2" aria-label="Parley, inicio">
            <svg viewBox="0 0 40 32" class="h-6 w-7" fill="none" aria-hidden="true">
                <path d="M18.5 2C8.6 2 2 8.4 2 16.5C2 24.6 8.3 30 17.5 30C22.4 30 25.8 28.4 28.5 26.8C33.4 26.5 38 22.8 38 16.5C38 8.4 28.4 2 18.5 2Z" fill="#111111"/>
                <ellipse cx="14.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
                <ellipse cx="22.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
            </svg>
            <span class="text-pequeno font-bold">Parley</span>
        </a>
        <div class="flex items-center gap-2">
            <x-boton variante="secundario" icono="mensaje" :flecha="false" href="{{ route('chats') }}" class="!px-4 !py-2 text-etiqueta">Volver a chats</x-boton>
            <x-boton type="button" variante="secundario" :flecha="false" data-cerrar-sesion class="!px-4 !py-2 text-etiqueta">Cerrar sesión</x-boton>
        </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-[50rem] flex-1 flex-col gap-4 px-4 py-4 sm:py-5">
        <x-tarjeta etiqueta="Mi perfil" class="border border-borde p-5 sm:p-6">
            <form id="form-perfil" method="post" novalidate class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="relative shrink-0">
                        <span data-avatar-perfil class="relative inline-block size-16" style="width:4rem;height:4rem"></span>
                        <x-boton-icono icono="camara" etiqueta="Cambiar foto" variante="borde" tamano="sm" :redondo="true" data-cambiar-foto class="absolute right-0 bottom-0 !size-7 bg-papel" />
                        <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" aria-label="Elegir una foto de perfil">
                    </div>
                    <div class="min-w-0">
                        <h1 data-perfil-nombre class="truncate text-base font-bold">Tu nombre</h1>
                        <p data-perfil-usuario class="truncate text-xs text-gris"></p>
                        <p class="text-xs text-gris">JPG, PNG o WebP, hasta 2 MB.</p>
                        <x-chip color="cielo" data-perfil-estado class="mt-1 max-w-full whitespace-normal!" hidden></x-chip>
                    </div>
                </div>

                    <fieldset class="flex flex-col items-end gap-1.5">
                        <legend class="sr-only">Color del avatar</legend>
                        <span class="text-xs font-medium">Color del avatar</span>
                        <div class="flex gap-2">
                            @foreach ($colores as $valor => [$nombre, $fondo])
                                <label class="relative cursor-pointer">
                                    <input type="radio" name="colorAvatar" value="{{ $valor }}" class="peer sr-only">
                                    <span class="{{ $fondo }} grid size-8 place-items-center rounded-full border border-borde text-transparent transition peer-checked:border-2 peer-checked:border-tinta peer-checked:text-tinta peer-focus-visible:ring-2 peer-focus-visible:ring-tinta peer-focus-visible:ring-offset-2">
                                        <x-icono nombre="check" class="size-4" grosor="2.5" />
                                    </span>
                                    <span class="sr-only">{{ $nombre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="sm:col-span-2">
                        <output data-estado-foto class="block text-xs text-gris" hidden>Subiendo la foto…</output>
                        <p data-error-foto role="alert" class="mt-2 rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>
                        <p data-error-general role="alert" class="mt-2 rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>
                    </div>

                    <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2 sm:gap-x-4 sm:gap-y-3">
                        <x-campo etiqueta="Nombre" name="nombre" autocomplete="name" maxlength="80" required class="!py-2" />
                        <x-campo etiqueta="Mensaje de estado" name="mensajeEstado" maxlength="140" placeholder="Disponible, en clase, de viaje…" ayuda="Lo ve quien abra tu perfil. Hasta 140 caracteres." class="!py-2" />
                        <x-campo etiqueta="Nombre de usuario" name="nombreUsuario" disabled ayuda="No se puede cambiar." class="!py-2" />
                        <x-campo etiqueta="Correo" name="email" type="email" disabled class="!py-2" />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 sm:col-span-2">
                        <x-boton type="submit" class="!bg-limon !text-tinta">Guardar cambios</x-boton>
                        <x-chip color="menta" data-guardado role="status" hidden>Cambios guardados</x-chip>
                    </div>
            </form>
        </x-tarjeta>

        <x-tarjeta etiqueta="Buscar personas" class="border border-borde p-5 sm:p-6">
            <form id="form-buscar" method="get" action="#" role="search" novalidate>
                <x-campo etiqueta="Nombre de usuario o correo" name="q" type="search" autocomplete="off" maxlength="50" placeholder="dome, danny@parley.test…" class="!py-2" />
            </form>

            <div aria-live="polite" class="mt-3">
                <p data-estado-busqueda class="text-xs text-gris">Escribe al menos 2 caracteres para buscar.</p>
                <p data-error-busqueda role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>
                <ul data-resultados class="mt-2 flex flex-col gap-2 sm:grid sm:grid-cols-2"></ul>
            </div>
        </x-tarjeta>
    </main>

    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-7 w-full shrink-0 sm:h-9" aria-hidden="true" focusable="false">
        <path class="fill-menta" d="M0 40C80 10 160 10 240 40s160 30 240 0 160-30 240 0 160 30 240 0 160-30 240 0 160 30 240 0v40H0Z"/>
    </svg>
</div>
@endsection
