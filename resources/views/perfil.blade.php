{{--
| Perfil y buscador de usuarios (Dome). Todo lo dibuja resources/js/perfil.js con la API:
| esta página solo trae la estructura con los componentes de la guía de estilo.
--}}
@extends('layouts.app')

@section('titulo', 'Mi perfil')

@php
    // Clases completas: Tailwind solo genera las que ve escritas
    $colores = [
        'limon' => ['Limón', 'bg-limon'],
        'rosa' => ['Rosa', 'bg-rosa'],
        'menta' => ['Menta', 'bg-menta'],
        'cielo' => ['Cielo', 'bg-cielo'],
    ];
@endphp

@section('contenido')
<div id="pantalla-perfil" class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:py-6">

    <header class="flex items-center justify-between rounded-tarjeta bg-papel py-3 pr-3 pl-5 sm:pl-6">
        <a href="{{ route('inicio') }}" class="flex items-center gap-3" aria-label="Parley, inicio">
            <svg viewBox="0 0 44 30" class="h-7 w-auto" aria-hidden="true">
                <ellipse cx="13" cy="15" rx="11" ry="13.5" class="fill-tinta" transform="rotate(-8 13 15)"/>
                <ellipse cx="31" cy="15.5" rx="10" ry="12.5" class="fill-tinta" transform="rotate(-4 31 15.5)"/>
                <circle cx="16" cy="11" r="2.6" class="fill-papel"/>
                <circle cx="33.5" cy="11.5" r="2.3" class="fill-papel"/>
            </svg>
            <span class="text-subtitulo font-bold tracking-wide">Parley</span>
        </a>

        <x-boton type="button" variante="secundario" :flecha="false" data-cerrar-sesion>Cerrar sesión</x-boton>
    </header>

    <div class="grid items-start gap-4 md:grid-cols-[1.1fr_1fr]">

        {{-- Mi perfil --}}
        <x-tarjeta etiqueta="Mi perfil" class="sm:p-8">
            <div class="flex items-center gap-5">
                <div class="relative shrink-0">
                    <span data-avatar-perfil class="relative inline-block size-28 sm:size-32"></span>
                    <x-boton-icono icono="camara" etiqueta="Cambiar foto" variante="limon" tamano="sm" :redondo="true" data-cambiar-foto class="absolute right-0 bottom-0" />
                    {{-- Se abre con el botón de la cámara; la foto se sube apenas se elige --}}
                    <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" aria-label="Elegir una foto de perfil">
                </div>

                <div class="min-w-0">
                    {{-- perfil.js pone aquí el nombre; mientras tanto el encabezado ya tiene texto --}}
                    <h2 data-perfil-nombre class="truncate text-subtitulo">Tu nombre</h2>
                    <p data-perfil-usuario class="text-pequeno text-gris"></p>
                    <x-chip color="cielo" data-perfil-estado class="mt-2 max-w-full whitespace-normal!" hidden></x-chip>
                </div>
            </div>

            <p class="mt-4 text-pequeno text-gris">JPG, PNG o WebP, hasta 2 MB.</p>
            <output data-estado-foto class="mt-2 block text-pequeno" hidden>Subiendo la foto…</output>
            <p data-error-foto role="alert" class="mt-2 rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

            <form id="form-perfil" method="post" novalidate class="mt-6 flex flex-col gap-4">
                <p data-error-general role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

                <x-campo etiqueta="Nombre" name="nombre" autocomplete="name" maxlength="80" required />
                <x-campo etiqueta="Mensaje de estado" name="mensajeEstado" maxlength="140" placeholder="Disponible, en clase, de viaje…" ayuda="Lo ve quien abra tu perfil. Hasta 140 caracteres." />

                <fieldset class="flex flex-col gap-2">
                    <legend class="text-pequeno font-medium">Color del avatar</legend>
                    <div class="flex gap-3">
                        @foreach ($colores as $valor => [$nombre, $fondo])
                            <label class="relative cursor-pointer">
                                <input type="radio" name="colorAvatar" value="{{ $valor }}" class="peer sr-only">
                                <span class="{{ $fondo }} grid size-11 place-items-center rounded-full border border-borde text-transparent transition peer-checked:border-2 peer-checked:border-tinta peer-checked:text-tinta peer-focus-visible:ring-2 peer-focus-visible:ring-tinta peer-focus-visible:ring-offset-2">
                                    <x-icono nombre="check" class="size-4" grosor="2.5" />
                                </span>
                                <span class="sr-only">{{ $nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <x-campo etiqueta="Nombre de usuario" name="nombreUsuario" disabled ayuda="No se puede cambiar." />
                <x-campo etiqueta="Correo" name="email" type="email" disabled />

                <div class="flex flex-wrap items-center gap-4">
                    <x-boton type="submit">Guardar cambios</x-boton>
                    <x-chip color="menta" data-guardado role="status" hidden>Cambios guardados</x-chip>
                </div>
            </form>
        </x-tarjeta>

        {{-- Buscador de usuarios --}}
        <x-tarjeta etiqueta="Buscar personas" class="sm:p-8">
            <form id="form-buscar" method="get" action="#" role="search" novalidate>
                <x-campo etiqueta="Nombre de usuario o correo" name="q" type="search" autocomplete="off" maxlength="50" placeholder="dome, danny@parley.test…" />
            </form>

            <div aria-live="polite" class="mt-4">
                <p data-estado-busqueda class="text-pequeno text-gris">Escribe al menos 2 caracteres para buscar.</p>
                <p data-error-busqueda role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>
                <ul data-resultados class="mt-3 flex flex-col gap-2"></ul>
            </div>
        </x-tarjeta>
    </div>
</div>
@endsection
