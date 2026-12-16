@extends('auth.marco')

@section('titulo', 'Iniciar sesión')
@section('color-mascota', 'cielo')
@section('encabezado', 'Hola de nuevo.')
@section('bajada', 'Entra para seguir conversando.')

@section('formulario')
    {{--
    | Lo envía resources/js/auth.js. El botón nace deshabilitado y el JS lo activa: antes de eso
    | el navegador no envía nada, ni con clic ni con Enter. method="post" evita la clave en la URL.
    --}}
    <form id="form-login" method="post" novalidate class="flex flex-col gap-4">
        {{-- auth.js muestra el que pida ?aviso= en la URL --}}
        <output data-aviso="registrado" class="block rounded-campo bg-menta px-4 py-3 text-pequeno font-normal" hidden>
            Tu cuenta está lista. Inicia sesión.
        </output>
        <output data-aviso="vencida" class="block rounded-campo bg-limon px-4 py-3 text-pequeno font-normal" hidden>
            Tu sesión venció. Inicia sesión otra vez.
        </output>
        <output data-aviso="google-cancelado" class="block rounded-campo bg-limon px-4 py-3 text-pequeno font-normal" hidden>
            Cancelaste el inicio de sesión con Google.
        </output>
        <p data-aviso="google-error" role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden>
            No pudimos iniciar sesión con Google. Intenta otra vez.
        </p>
        <p data-aviso="google-suspendida" role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden>
            La cuenta está suspendida.
        </p>
        <p data-error-general role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

        <x-campo etiqueta="Correo" name="email" type="email" autocomplete="email" placeholder="tu@correo.com" required class="placeholder:text-pequeno placeholder:font-normal" />
        <x-campo etiqueta="Contraseña" name="password" type="password" autocomplete="current-password" required class="!py-2" />

        <x-boton type="submit" class="mt-1 w-full max-w-sm self-center justify-center" disabled>Iniciar sesión</x-boton>
    </form>

    <div class="mt-6 flex items-center gap-3 text-pequeno text-gris" aria-hidden="true">
        <span class="h-px flex-1 bg-borde"></span>
        o
        <span class="h-px flex-1 bg-borde"></span>
    </div>

    {{-- Es un enlace, no un fetch: el navegador va a Google y vuelve a /auth/google/retorno --}}
    <x-boton variante="secundario" :flecha="false" href="/api/auth/google/redirect" data-google class="mt-6 w-full">Continuar con Google</x-boton>
@endsection

@section('pie')
    ¿No tienes cuenta?
    <x-boton variante="enlace" href="{{ route('registro') }}">Crear cuenta</x-boton>
@endsection
