@extends('layouts.app')

@section('titulo', 'Mensajería en tiempo real')

@php
    $caracteristicas = [
        ['color' => 'fill-menta', 'chip' => 'bg-menta', 'titulo' => 'Mensajes al instante', 'texto' => 'Llegan por WebSocket apenas se guardan, en orden y sin duplicados.', 'etiqueta' => 'Tiempo real'],
        ['color' => 'fill-rosa', 'chip' => 'bg-rosa', 'titulo' => 'Chats y grupos', 'texto' => 'Conversa uno a uno o arma grupos con quien quieras.', 'etiqueta' => 'Grupos'],
        ['color' => 'fill-cielo', 'chip' => 'bg-cielo', 'titulo' => 'Siempre seguro', 'texto' => 'Sesiones con JWT, ingreso con Google y conexión cifrada.', 'etiqueta' => 'JWT · OAuth 2.0'],
    ];
@endphp

@section('contenido')
<div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:py-6">

    {{-- Encabezado --}}
    <header class="flex items-center justify-between rounded-tarjeta bg-papel py-3 pr-3 pl-5 sm:pl-6">
        <a href="{{ url('/') }}" class="flex items-center gap-3" aria-label="Parley, inicio">
            <svg viewBox="0 0 44 30" class="h-7 w-auto" aria-hidden="true">
                <ellipse cx="13" cy="15" rx="11" ry="13.5" class="fill-tinta" transform="rotate(-8 13 15)"/>
                <ellipse cx="31" cy="15.5" rx="10" ry="12.5" class="fill-tinta" transform="rotate(-4 31 15.5)"/>
                <circle cx="16" cy="11" r="2.6" class="fill-papel"/>
                <circle cx="33.5" cy="11.5" r="2.3" class="fill-papel"/>
            </svg>
            <span class="leading-none">
                <span class="block text-subtitulo font-bold tracking-wide">Parley</span>
                <span class="etiqueta text-[0.625rem] text-gris">Mensajería</span>
            </span>
        </a>

        <nav class="flex items-center gap-2 sm:gap-6" aria-label="Principal">
            <a href="{{ url('/login') }}" class="etiqueta hidden rounded-full px-2 py-2 hover:underline sm:inline">Iniciar sesión</a>
            <a href="{{ url('/registro') }}" class="group inline-flex items-center gap-3 rounded-full bg-tinta py-1.5 pr-1.5 pl-5 text-pequeno font-medium text-papel transition hover:-translate-y-0.5">
                Crear cuenta
                <span class="grid size-8 place-items-center rounded-full bg-limon text-tinta transition group-hover:translate-x-0.5">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </span>
            </a>
        </nav>
    </header>

    {{-- Portada --}}
    <section class="grid gap-4 md:grid-cols-[1.15fr_1fr]">
        <div class="relative overflow-hidden rounded-tarjeta bg-papel p-8 sm:p-12">
            <p class="etiqueta mb-6 text-gris">Aplicaciones Distribuidas · ESPE</p>
            <h1 class="text-titulo sm:text-titulo-grande">Hablemos,<br>en tiempo<br>real.</h1>
            <p class="mt-6 max-w-sm text-pequeno text-gris">
                Parley es una app de mensajería donde tus chats llegan al instante,
                en orden y a todos tus dispositivos. Simple, segura y muy tuya.
            </p>
            <a href="{{ url('/registro') }}" class="group mt-8 inline-flex items-center gap-4 rounded-full bg-tinta py-2 pr-2 pl-7 text-pequeno font-medium text-papel transition hover:-translate-y-0.5">
                Empezar a chatear
                <span class="grid size-9 place-items-center rounded-full bg-limon text-tinta transition group-hover:translate-x-0.5">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </span>
            </a>
        </div>

        <div class="relative grid min-h-80 place-items-center overflow-hidden rounded-tarjeta bg-cielo p-8">
            <img src="{{ asset('img/mascota.svg') }}" alt="" class="w-4/5 max-w-sm drop-shadow-[0_18px_24px_rgb(17_17_17/0.08)] motion-safe:animate-flotar">
            <div class="absolute right-4 bottom-4 rounded-[1.25rem] bg-papel px-5 py-4 sm:right-6 sm:bottom-6">
                <p class="text-subtitulo leading-snug">Tus chats,<br>al instante.</p>
                <span class="mt-2 ml-auto grid size-6 place-items-center rounded-full bg-limon">
                    <svg viewBox="0 0 24 24" class="size-3" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </span>
            </div>
        </div>
    </section>

    {{-- Características --}}
    <section class="grid gap-4 sm:grid-cols-3" aria-label="Qué ofrece Parley">
        @foreach ($caracteristicas as $c)
            <article class="flex flex-col rounded-tarjeta bg-papel p-6">
                <svg viewBox="0 0 120 110" class="mb-5 h-20 w-auto self-start" aria-hidden="true">
                    <path class="{{ $c['color'] }}" d="M58 6C83 4 108 18 114 44c6 25-6 51-30 60-23 9-55 7-71-10C-2 78 2 50 14 30 24 14 39 7 58 6Z"/>
                    <ellipse cx="62" cy="48" rx="4" ry="5.5" class="fill-tinta"/>
                    <ellipse cx="78" cy="49" rx="3.6" ry="5" class="fill-tinta"/>
                </svg>
                <h2 class="text-subtitulo">{{ $c['titulo'] }}</h2>
                <p class="mt-1 mb-5 text-pequeno text-gris">{{ $c['texto'] }}</p>
                <span class="etiqueta mt-auto self-start rounded-full {{ $c['chip'] }} px-3 py-1.5 normal-case tracking-normal">{{ $c['etiqueta'] }}</span>
            </article>
        @endforeach
    </section>

    <footer class="flex flex-wrap items-center justify-between gap-2 px-2 pt-2 pb-4 text-pequeno text-gris">
        <span>© {{ date('Y') }} Parley · Saray, Dome, Danny y Jeancarlo</span>
        <span class="etiqueta">NRC 36882</span>
    </footer>
</div>
@endsection
