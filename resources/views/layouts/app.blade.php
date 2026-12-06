{{--
| Layout base de todas las pantallas.
| Uso:  @extends('layouts.app')
|       @section('titulo', 'Chats')
|       @section('contenido') ... @endsection
|       @push('scripts') <script type="module">...</script> @endpush
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7F3EF">

    <title>@hasSection('titulo')@yield('titulo') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('clase-body', 'fondo-papel')">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:bg-tinta focus:px-5 focus:py-2 focus:text-papel">
        Saltar al contenido
    </a>

    <main id="contenido">
        @yield('contenido')
    </main>

    @stack('scripts')
</body>
</html>
