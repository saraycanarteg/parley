{{--
| Administración (Danny): usuarios con su interruptor para suspender y la bitácora con filtros.
| Todo lo dibuja resources/js/admin.js con la API (/api/admin/*); aquí solo va la estructura.
| Si quien entra no es administrador, admin.js lo lleva a /chats (la API igual responde 403).
--}}
@extends('layouts.app')

@section('titulo', 'Administración')
@section('clase-body', 'bg-crema')

@section('contenido')
<div id="pantalla-admin" class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:py-6">

    <header class="flex items-center justify-between rounded-tarjeta bg-papel py-3 pr-3 pl-5 sm:pl-6">
        <a href="{{ route('chats') }}" class="flex items-center gap-3" aria-label="Parley, volver a los chats">
            <svg viewBox="0 0 44 30" class="h-7 w-auto" aria-hidden="true">
                <ellipse cx="13" cy="15" rx="11" ry="13.5" class="fill-tinta" transform="rotate(-8 13 15)"/>
                <ellipse cx="31" cy="15.5" rx="10" ry="12.5" class="fill-tinta" transform="rotate(-4 31 15.5)"/>
                <circle cx="16" cy="11" r="2.6" class="fill-papel"/>
                <circle cx="33.5" cy="11.5" r="2.3" class="fill-papel"/>
            </svg>
            <span class="text-subtitulo font-bold tracking-wide">Parley</span>
        </a>
        <x-boton variante="secundario" icono="mensaje" href="{{ route('chats') }}">Volver a los chats</x-boton>
    </header>

    <div>
        <h1 class="text-titulo">Administración</h1>
        <p class="text-pequeno text-gris">Suspende cuentas y revisa lo que pasa en el sistema.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">

        {{-- Usuarios --}}
        <x-tarjeta etiqueta="Usuarios">
            <form data-buscar-usuarios role="search" novalidate class="mb-4">
                <x-campo etiqueta="Buscar por nombre, usuario o correo" name="q" type="search" maxlength="50" autocomplete="off" />
            </form>

            <p data-usuarios-estado class="py-4 text-center text-pequeno text-gris" aria-live="polite">Cargando usuarios…</p>
            <ul data-usuarios class="-mx-2 flex flex-col divide-y divide-borde"></ul>

            <nav data-usuarios-paginas class="mt-4 flex items-center justify-between gap-2" aria-label="Páginas de usuarios" hidden>
                <x-boton variante="secundario" :flecha="false" data-pagina-anterior>Anterior</x-boton>
                <span data-usuarios-pagina class="text-pequeno text-gris"></span>
                <x-boton variante="secundario" :flecha="false" data-pagina-siguiente>Siguiente</x-boton>
            </nav>
        </x-tarjeta>

        {{-- Bitácora --}}
        <x-tarjeta etiqueta="Bitácora">
            <form data-filtros-bitacora novalidate class="mb-5 grid gap-3 sm:grid-cols-2">
                <x-select etiqueta="Nivel" name="nivel" placeholder="" :opciones="['' => 'Todos', 'INFO' => 'Información', 'ADVERTENCIA' => 'Advertencia', 'ERROR' => 'Error']" seleccionado="" />
                <x-campo etiqueta="Tipo (empieza con)" name="tipo" maxlength="60" autocomplete="off" placeholder="login, acceso, cuenta…" />
                <x-campo etiqueta="Desde" name="desde" type="date" />
                <x-campo etiqueta="Hasta" name="hasta" type="date" />
                <x-campo etiqueta="Id de usuario" name="usuarioId" type="number" min="1" inputmode="numeric" />
                <div class="flex items-end gap-2">
                    <x-boton type="submit" icono="buscar">Filtrar</x-boton>
                    <x-boton variante="enlace" :flecha="false" type="reset">Limpiar</x-boton>
                </div>
            </form>

            <p data-eventos-estado class="py-4 text-center text-pequeno text-gris" aria-live="polite">Cargando la bitácora…</p>
            <ol data-eventos class="flex flex-col divide-y divide-borde"></ol>

            <div class="mt-4 flex justify-center">
                <x-boton variante="secundario" :flecha="false" data-mas-eventos hidden>Cargar más</x-boton>
            </div>
        </x-tarjeta>
    </div>
</div>

{{-- Interruptor de la guía para cada usuario: admin.js lo copia y le pone id y etiqueta --}}
<template id="plantilla-interruptor">
    <x-interruptor etiqueta="Cuenta activa" name="activa" :ocultar-etiqueta="true" />
</template>
@endsection
