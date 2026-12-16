{{--
| Administración (Danny): usuarios con su interruptor para suspender y la bitácora con filtros.
| Todo lo dibuja resources/js/admin.js con la API (/api/admin/*); aquí solo va la estructura.
| Si quien entra no es administrador, admin.js lo lleva a /chats (la API igual responde 403).
| Sigue el diseño de perfil y chats: barra superior a lo ancho y tarjetas con borde sobre papel.
--}}
@extends('layouts.app')

@section('titulo', 'Administración')
@section('clase-body', 'bg-papel')

@section('contenido')
<div id="pantalla-admin" class="flex min-h-dvh w-full flex-col bg-papel">
    <header class="w-full shrink-0 border-b border-borde bg-papel">
        <div class="mx-auto flex h-14 w-full max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('chats') }}" class="flex items-center gap-2" aria-label="Parley, volver a los chats">
                <svg viewBox="0 0 40 32" class="h-6 w-7" fill="none" aria-hidden="true">
                    <path d="M18.5 2C8.6 2 2 8.4 2 16.5C2 24.6 8.3 30 17.5 30C22.4 30 25.8 28.4 28.5 26.8C33.4 26.5 38 22.8 38 16.5C38 8.4 28.4 2 18.5 2Z" fill="#111111"/>
                    <ellipse cx="14.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
                    <ellipse cx="22.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
                </svg>
                <span class="text-pequeno font-bold">Parley</span>
                <span class="text-pequeno text-gris">/ Administración</span>
            </a>
            <x-boton variante="secundario" icono="mensaje" :flecha="false" href="{{ route('chats') }}" class="!px-4 !py-2 text-etiqueta">Volver a los chats</x-boton>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 px-4 py-4 sm:px-6 sm:py-5">
        <div>
            <h1 class="text-base font-bold">Administración</h1>
            <p class="text-xs text-gris">Suspende cuentas y revisa lo que pasa en el sistema.</p>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">

            {{-- Usuarios --}}
            <x-tarjeta etiqueta="Usuarios" class="border border-borde p-5 sm:p-6">
                <form data-buscar-usuarios role="search" novalidate class="mb-3">
                    <x-campo etiqueta="Buscar por nombre, usuario o correo" name="q" type="search" maxlength="50" autocomplete="off" class="!py-2" />
                </form>

                <p data-usuarios-estado class="py-4 text-center text-xs text-gris" aria-live="polite">Cargando usuarios…</p>
                <ul data-usuarios class="-mx-2 flex flex-col divide-y divide-borde"></ul>

                <nav data-usuarios-paginas class="mt-3 flex items-center justify-between gap-2 border-t border-borde pt-3" aria-label="Páginas de usuarios" hidden>
                    <x-boton variante="secundario" :flecha="false" data-pagina-anterior class="!px-4 !py-2 text-etiqueta">Anterior</x-boton>
                    <span data-usuarios-pagina class="text-xs text-gris"></span>
                    <x-boton variante="secundario" :flecha="false" data-pagina-siguiente class="!px-4 !py-2 text-etiqueta">Siguiente</x-boton>
                </nav>
            </x-tarjeta>

            {{-- Bitácora --}}
            <x-tarjeta etiqueta="Bitácora" class="border border-borde p-5 sm:p-6">
                <form data-filtros-bitacora novalidate class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <x-select etiqueta="Nivel" name="nivel" placeholder="" :opciones="['' => 'Todos', 'INFO' => 'Información', 'ADVERTENCIA' => 'Advertencia', 'ERROR' => 'Error']" seleccionado="" />
                    <x-campo etiqueta="Tipo (empieza con)" name="tipo" maxlength="60" autocomplete="off" placeholder="login, acceso, cuenta…" class="!py-2" />
                    <x-campo etiqueta="Id de usuario" name="usuarioId" type="number" min="1" inputmode="numeric" class="!py-2" />
                    <x-campo etiqueta="Desde" name="desde" type="date" class="!py-2" />
                    <x-campo etiqueta="Hasta" name="hasta" type="date" class="!py-2" />
                    <div class="flex items-end gap-2">
                        <x-boton type="submit" icono="buscar" class="!px-4 !py-2 text-etiqueta">Filtrar</x-boton>
                        <x-boton variante="enlace" :flecha="false" type="reset" class="text-etiqueta">Limpiar</x-boton>
                    </div>
                </form>

                <p data-eventos-estado class="border-t border-borde py-4 text-center text-xs text-gris" aria-live="polite">Cargando la bitácora…</p>
                <ol data-eventos class="flex flex-col divide-y divide-borde"></ol>

                <nav data-eventos-paginas class="mt-3 flex items-center justify-between gap-2 border-t border-borde pt-3" aria-label="Páginas de la bitácora" hidden>
                    <x-boton variante="secundario" :flecha="false" data-eventos-anterior class="!px-4 !py-2 text-etiqueta">Anterior</x-boton>
                    <span data-eventos-pagina class="text-xs text-gris"></span>
                    <x-boton variante="secundario" :flecha="false" data-eventos-siguiente class="!px-4 !py-2 text-etiqueta">Siguiente</x-boton>
                </nav>
            </x-tarjeta>
        </div>
    </main>
</div>

{{-- Interruptor de la guía para cada usuario: admin.js lo copia y le pone id y etiqueta --}}
<template id="plantilla-interruptor">
    <x-interruptor etiqueta="Cuenta activa" name="activa" :ocultar-etiqueta="true" />
</template>
@endsection
