@extends('layouts.app')

@section('titulo', 'Mensajería en tiempo real')
@section('clase-body', 'bg-papel text-tinta')

@section('contenido')
<div class="flex min-h-dvh flex-col bg-papel">
    <header class="w-full border-b border-borde bg-papel">
        <nav aria-label="Navegación principal" class="mx-auto flex h-14 w-full items-center justify-between px-[6%]">
            <a href="{{ route('inicio') }}" class="inline-flex items-center gap-2 rounded-full" aria-label="Parley, inicio">
                <svg viewBox="0 0 40 32" class="h-7 w-9" fill="none" aria-hidden="true">
                    <path d="M18.5 2C8.6 2 2 8.4 2 16.5C2 24.6 8.3 30 17.5 30C22.4 30 25.8 28.4 28.5 26.8C33.4 26.5 38 22.8 38 16.5C38 8.4 28.4 2 18.5 2Z" fill="#111111"/>
                    <ellipse cx="14.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
                    <ellipse cx="22.5" cy="15.5" rx="2.1" ry="3.2" fill="#FFFFFF"/>
                </svg>
                <span class="text-base font-bold">Parley</span>
            </a>
            <div class="flex items-center gap-4 sm:gap-5">
                <a href="{{ route('login') }}" class="text-[0.625rem] uppercase tracking-wide text-gris transition hover:text-tinta sm:text-etiqueta">Iniciar sesión</a>
                <a href="{{ route('registro') }}" class="rounded-full bg-limon px-5 py-2 text-[0.7rem] font-medium text-tinta transition hover:opacity-80 sm:text-pequeno">Crear cuenta</a>
            </div>
        </nav>
    </header>

    <div class="flex flex-1 flex-col">
        <section aria-labelledby="hero-heading" class="w-full px-4 py-10 sm:px-8 sm:py-12" style="background-image:repeating-linear-gradient(90deg,#a9d3ff 0,#a9d3ff 50px,#8fc5f7 50px,#8fc5f7 100px)">
            <div class="mx-auto grid w-full grid-cols-1 items-center gap-6 rounded-[1.65rem] border-2 border-papel bg-papel p-6 sm:px-10 sm:py-14 md:min-h-[27rem] md:w-[80%] md:grid-cols-[minmax(320px,0.8fr)_1.2fr] md:gap-10 lg:px-12">
                <div class="flex min-h-56 flex-col items-center justify-center gap-5 rounded-[1.2rem] bg-[#e7f2ff] p-6 md:min-h-[16rem]">
                    <x-mascota color="papel" fondo="limon" class="w-36" />
                    <div class="flex w-full items-center justify-between gap-2 rounded-full border border-borde bg-papel px-3 py-1.5">
                        <span class="flex items-center gap-2 text-xs"><span class="size-2.5 rounded-full border border-menta bg-menta"></span>¿Listo el demo?</span>
                        <span class="font-mono text-xs text-gris">19:40</span>
                    </div>
                </div>

                <div class="flex flex-col items-start gap-5 md:py-1">
                    <span class="text-xs uppercase tracking-wide text-gris">Aplicaciones Distribuidas · ESPE</span>
                    <h1 id="hero-heading" class="max-w-[540px] text-[2.8rem] leading-[1.08] font-bold tracking-tight lg:text-[3.5rem]">Hablemos, en tiempo real.</h1>
                    <p class="max-w-[460px] text-base leading-7 text-gris">Tus chats llegan al instante, en orden y a todos tus dispositivos.</p>
                    <div class="flex flex-wrap items-center gap-6 pt-1">
                        <a href="{{ route('registro') }}" class="rounded-full bg-limon px-6 py-3 text-sm font-medium text-tinta transition hover:opacity-80">Empezar a chatear <span aria-hidden="true" class="ml-2">→</span></a>
                        <a href="{{ route('login') }}" class="text-sm font-medium underline underline-offset-4">Ya tengo cuenta</a>
                    </div>
                </div>
            </div>
        </section>

        <section aria-label="Qué ofrece Parley" class="w-full bg-papel px-4 py-8 sm:px-8 sm:py-9">
            <div class="mx-auto grid w-full grid-cols-1 gap-4 md:w-[90%] md:grid-cols-3 md:gap-5 lg:gap-7">
                <article class="flex min-h-[9.3rem] flex-col items-center justify-center gap-1.5 rounded-[1.2rem] bg-menta px-5 py-5 text-center text-tinta">
                    <h2 class="text-base font-bold uppercase">Mensajes al instante</h2>
                    <p class="max-w-xs text-[0.75rem] leading-[1.2rem]">Llegan por WebSocket apenas se guardan,<br class="hidden lg:block"> en orden y sin duplicados.</p>
                    <span class="mt-2 rounded-full bg-papel px-3 py-1 font-mono text-[0.55rem] uppercase tracking-wide">Tiempo real</span>
                </article>
                <article class="flex min-h-[9.3rem] flex-col items-center justify-center gap-1.5 rounded-[1.2rem] bg-rosa px-5 py-5 text-center text-tinta">
                    <h2 class="text-base font-bold uppercase">Chats y grupos</h2>
                    <p class="max-w-xs text-[0.75rem] leading-[1.2rem]">Conversa uno a uno o arma grupos con quien quieras en segundos.</p>
                    <span class="mt-2 rounded-full bg-papel px-3 py-1 font-mono text-[0.55rem] uppercase tracking-wide">Grupos</span>
                </article>
                <article class="flex min-h-[9.3rem] flex-col items-center justify-center gap-1.5 rounded-[1.2rem] bg-limon px-5 py-5 text-center text-tinta">
                    <h2 class="text-base font-bold uppercase">Siempre seguro</h2>
                    <p class="max-w-xs text-[0.75rem] leading-[1.2rem]">Sesiones con JWT, ingreso con Google y conexión cifrada.</p>
                    <span class="mt-2 rounded-full bg-papel px-3 py-1 font-mono text-[0.55rem] uppercase tracking-wide">JWT · OAuth 2.0</span>
                </article>
            </div>
        </section>
    </div>

    <footer class="mx-auto flex w-full flex-wrap items-center justify-between gap-2 px-[6%] py-5 text-etiqueta text-gris">
        <span>© {{ date('Y') }} Parley · Saray, Dome, Danny y Jeancarlo</span>
        <span>ESPE · Aplicaciones Distribuidas</span>
    </footer>
</div>
@endsection
