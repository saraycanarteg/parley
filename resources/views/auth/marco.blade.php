{{--
| Marco de las pantallas de acceso: título grande, tarjeta con el formulario,
| mascota sobre una mancha limón y borde ondulado al pie.
--}}
@extends('layouts.app')
@section('clase-body', 'bg-papel text-tinta')

@section('contenido')
@php($colorMascota = trim($__env->yieldContent('color-mascota', 'cielo')))
<div class="flex min-h-dvh flex-col bg-papel">
    <header class="mx-auto w-full max-w-5xl px-4 pt-3">
        <a href="{{ route('inicio') }}" class="inline-flex items-center gap-2 py-1 text-pequeno font-medium hover:underline">
            <x-icono nombre="flecha-izquierda" class="size-4" grosor="2" />
            Parley
        </a>
    </header>

    <div class="mx-auto grid w-full max-w-6xl flex-1 content-center items-center gap-2 px-4 py-2 md:grid-cols-2 md:gap-8">
        <div class="mx-auto w-full max-w-md">
            <h1 class="text-[1.75rem] leading-tight font-bold md:text-[2.25rem]">@yield('encabezado')</h1>
            <p class="mt-2 text-pequeno font-normal text-[#514e49]">@yield('bajada')</p>

            <x-tarjeta class="mt-3 p-4 sm:p-5">
                @yield('formulario')
            </x-tarjeta>

            <p class="mt-2 flex flex-wrap items-center justify-center gap-x-3 text-pequeno font-normal text-[#514e49]">
                @yield('pie')
            </p>
        </div>

        {{-- En móvil va arriba y pequeña; en escritorio, a la derecha --}}
        <div class="order-first grid place-items-center md:order-last">
            <x-mascota :color="$colorMascota" fondo="limon" :animada="true" class="w-16 md:w-full md:max-w-xs" />
        </div>
    </div>

    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-8 w-full shrink-0 md:h-12" aria-hidden="true" focusable="false">
        <path class="fill-menta" d="M0 40C80 10 160 10 240 40s160 30 240 0 160-30 240 0 160 30 240 0 160-30 240 0 160 30 240 0v40H0Z"/>
    </svg>
</div>
@endsection
