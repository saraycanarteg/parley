@extends('auth.marco')

@section('titulo', 'Iniciar sesión')
@section('encabezado', 'Hola de nuevo.')
@section('bajada', 'Entra para seguir conversando.')

@section('formulario')
    {{--
    | Lo envía resources/js/auth.js. El botón nace deshabilitado y el JS lo activa: antes de eso
    | el navegador no envía nada, ni con clic ni con Enter. method="post" evita la clave en la URL.
    --}}
    <form id="form-login" method="post" novalidate class="flex flex-col gap-4">
        {{-- auth.js muestra el que pida ?aviso= en la URL --}}
        <p data-aviso="registrado" role="status" class="rounded-campo bg-menta px-4 py-3 text-pequeno font-normal" hidden>
            Tu cuenta está lista. Inicia sesión.
        </p>
        <p data-aviso="vencida" role="status" class="rounded-campo bg-limon px-4 py-3 text-pequeno font-normal" hidden>
            Tu sesión venció. Inicia sesión otra vez.
        </p>
        <p data-error-general role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

        <x-campo etiqueta="Correo" name="email" type="email" autocomplete="email" placeholder="tu@correo.com" required />
        <x-campo etiqueta="Contraseña" name="password" type="password" autocomplete="current-password" required />

        <x-boton type="submit" class="mt-2 self-start" disabled>Iniciar sesión</x-boton>
    </form>
@endsection

@section('pie')
    ¿No tienes cuenta?
    <x-boton variante="enlace" href="{{ route('registro') }}">Crear cuenta</x-boton>
@endsection
