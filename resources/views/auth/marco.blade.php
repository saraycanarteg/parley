{{--
| Marco de las pantallas de acceso: título grande, tarjeta con el formulario,
| mascota sobre una mancha limón y borde ondulado al pie.
--}}
@extends('layouts.app')

@section('contenido')
<div class="flex min-h-dvh flex-col">
    <header class="mx-auto w-full max-w-5xl px-4 pt-5">
        <a href="{{ route('inicio') }}" class="inline-flex items-center gap-2 py-1 text-pequeno font-medium hover:underline">
            <x-icono nombre="flecha-izquierda" class="size-4" grosor="2" />
            Parley
        </a>
    </header>

    <div class="mx-auto grid w-full max-w-5xl flex-1 content-center items-center gap-4 px-4 py-6 md:grid-cols-2 md:gap-12">
        <div class="mx-auto w-full max-w-md">
            <h1 class="text-titulo md:text-titulo-grande">@yield('encabezado')</h1>
            <p class="mt-2 text-pequeno text-gris">@yield('bajada')</p>

            <x-tarjeta class="mt-6">
                @yield('formulario')
            </x-tarjeta>

            <p class="mt-4 flex flex-wrap items-center justify-center gap-x-3 text-pequeno text-gris">
                @yield('pie')
            </p>
        </div>

        {{-- En móvil va arriba y pequeña; en escritorio, a la derecha --}}
        <div class="order-first grid place-items-center md:order-last">
            <x-mascota color="papel" fondo="limon" :animada="true" class="w-32 md:w-full md:max-w-sm" />
        </div>
    </div>

    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-10 w-full shrink-0 md:h-20" aria-hidden="true" focusable="false">
        <path class="fill-menta" d="M0 40C80 10 160 10 240 40s160 30 240 0 160-30 240 0 160 30 240 0 160-30 240 0 160 30 240 0v40H0Z"/>
    </svg>
</div>
@endsection
