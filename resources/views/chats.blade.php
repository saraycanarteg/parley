{{--
| Pantalla principal (Saray): lista de chats a la izquierda y el chat abierto a la derecha.
| Desde 1024 px la barra lateral mide 360 px; debajo de 768 px se ve una vista a la vez
| (data-vista="lista" o "chat") con un botón para volver.
| Todo el contenido lo dibuja resources/js/chat.js con la API; aquí solo va la estructura.
--}}
@extends('layouts.app')

@section('titulo', 'Chats')
@section('clase-body', 'bg-papel')

@section('contenido')
<div id="pantalla-chats" data-vista="lista" class="group/chats flex h-dvh w-full min-w-0 overflow-hidden bg-papel">

    {{-- Barra lateral --}}
    <aside data-zona-lista class="flex min-h-0 w-full flex-col border-r border-borde bg-papel group-data-[vista=chat]/chats:hidden md:w-[320px] md:shrink-0 md:group-data-[vista=chat]/chats:flex lg:w-[340px]" aria-label="Conversaciones">
        <header class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-borde px-5">
            <a href="{{ route('chats') }}" class="flex items-center gap-3" aria-label="Parley, chats">
                <svg viewBox="0 0 44 30" class="h-7 w-auto" aria-hidden="true">
                    <ellipse cx="13" cy="15" rx="11" ry="13.5" class="fill-tinta" transform="rotate(-8 13 15)"/>
                    <ellipse cx="31" cy="15.5" rx="10" ry="12.5" class="fill-tinta" transform="rotate(-4 31 15.5)"/>
                    <circle cx="16" cy="11" r="2.6" class="fill-papel"/>
                    <circle cx="33.5" cy="11.5" r="2.3" class="fill-papel"/>
                </svg>
                <span class="text-subtitulo font-bold tracking-wide">Parley</span>
            </a>

            <nav class="flex items-center gap-1" aria-label="Cuenta">
                <x-boton-icono icono="usuario" etiqueta="Mi perfil" variante="fantasma" tamano="sm" href="{{ route('perfil') }}" />
                <x-boton-icono icono="salir" etiqueta="Cerrar sesión" variante="fantasma" tamano="sm" data-cerrar-sesion />
            </nav>
        </header>

        {{-- Búsqueda de mensajes: mientras hay texto, los resultados reemplazan a la lista --}}
        <form data-buscador role="search" class="px-5 pt-3 pb-1" novalidate>
            <label for="buscar-mensajes" class="sr-only">Buscar en tus mensajes</label>
            <div class="flex items-center gap-2 rounded-full border border-borde bg-papel px-4 text-gris transition focus-within:border-cielo focus-within:ring-2 focus-within:ring-cielo/30">
                <x-icono nombre="buscar" class="size-4 shrink-0" />
                <input id="buscar-mensajes" name="q" type="search" maxlength="100" autocomplete="off" placeholder="Buscar mensajes…" class="h-10 min-w-0 flex-1 bg-transparent text-pequeno font-normal text-tinta outline-none placeholder:text-gris">
            </div>
        </form>

        <div data-solo-lista class="flex items-center justify-between px-5 pt-3 pb-2">
            <h2 class="etiqueta text-gris">Conversaciones</h2>
            {{-- Danny: modal de nuevo chat y nuevo grupo --}}
            <x-boton-icono icono="mas" etiqueta="Nueva conversación" variante="limon" tamano="sm" :redondo="true" data-abrir-modal="nueva-conversacion" />
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-3 pb-3">
            <div data-solo-lista>
                <p data-lista-estado class="px-2 py-6 text-center text-pequeno text-gris">Cargando tus conversaciones…</p>
                <ul data-lista-chats class="flex flex-col gap-1"></ul>
            </div>

            <div data-zona-busqueda aria-live="polite" class="pt-3" hidden>
                <h2 class="etiqueta px-2 pb-2 text-gris">Mensajes encontrados</h2>
                <p data-busqueda-estado class="px-2 py-6 text-center text-pequeno text-gris"></p>
                <ul data-resultados class="flex flex-col gap-1.5"></ul>
            </div>
        </div>
    </aside>

    {{-- Chat abierto --}}
    <section data-zona-chat class="hidden min-h-0 min-w-0 flex-1 flex-col overflow-hidden bg-papel group-data-[vista=chat]/chats:flex md:flex" aria-label="Chat">

        {{-- Sin chat abierto --}}
        <div data-chat-vacio class="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
            <x-mascota color="limon" fondo="cielo" class="w-44" />
            <p class="text-subtitulo">Elige una conversación</p>
            <p class="max-w-xs text-pequeno text-gris">Tus mensajes llegan al instante, en orden y a todos tus dispositivos.</p>
        </div>

        <div data-chat class="flex min-h-0 flex-1 flex-col" hidden>
            <header class="flex h-16 shrink-0 items-center gap-3 border-b border-borde px-3 sm:px-6">
                <x-boton-icono icono="flecha-izquierda" etiqueta="Volver a la lista" variante="fantasma" tamano="sm" data-volver class="md:hidden" />
                <span data-chat-avatar class="contents"></span>
                <div class="min-w-0 flex-1">
                    <h1 data-chat-nombre class="truncate text-subtitulo">Chat</h1>
                    <p data-chat-detalle class="truncate text-pequeno text-gris"></p>
                    <x-escribiendo conversacion-id="" data-chat-escribiendo />
                </div>
            </header>

            {{-- Mensajes: los lectores de pantalla anuncian los que llegan --}}
            <div data-chat-desplazable class="min-h-0 flex-1 overflow-y-auto bg-crema px-3 py-4 sm:px-8 lg:px-10">
                <div data-anteriores class="mb-3 flex justify-center" hidden>
                    <x-boton variante="secundario" :flecha="false">Cargar mensajes anteriores</x-boton>
                </div>
                <ol data-mensajes aria-live="polite" aria-relevant="additions" class="flex flex-col gap-1.5"></ol>
            </div>

            {{-- Compositor: Enter envía y Shift+Enter hace un salto de línea --}}
            <form data-compositor class="border-t border-borde p-3 sm:px-5" novalidate>
                <div class="flex items-end gap-2 rounded-[1.75rem] border border-borde bg-papel py-1.5 pr-1.5 pl-5 focus-within:border-tinta">
                    <label for="mensaje" class="sr-only">Escribe un mensaje</label>
                    <textarea
                        id="mensaje"
                        name="contenido"
                        rows="1"
                        maxlength="2000"
                        placeholder="Escribe un mensaje…"
                        aria-describedby="mensaje-contador"
                        class="max-h-40 min-h-10 flex-1 resize-none bg-transparent py-1.5 text-cuerpo outline-none placeholder:text-gris"
                    ></textarea>
                    <x-boton type="submit" icono="enviar" class="shrink-0">
                        <span class="sr-only sm:not-sr-only">Enviar</span>
                    </x-boton>
                </div>
                <p id="mensaje-contador" data-contador class="mt-1 pr-4 text-right text-pequeno text-gris" hidden></p>
            </form>
        </div>
    </section>
</div>

{{-- Danny: nuevo chat y nuevo grupo --}}
@include('conversaciones.nueva')
@include('conversaciones.info-grupo')
@include('admin.enlace')

{{-- Plantilla de los ticks: chat.js la copia en cada mensaje propio y ticks.js la repinta --}}
<template id="plantilla-ticks">
    <x-ticks conversacion-id="0" seq="0" />
</template>
@endsection
