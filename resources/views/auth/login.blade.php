@extends('auth.marco')

@section('titulo', 'Iniciar sesión')
@section('encabezado', 'Hola de nuevo.')
@section('bajada', 'Entra para seguir conversando.')

@section('formulario')
    {{-- Lo envía resources/js/auth.js. method="post" evita que la clave acabe en la URL si el JS no carga --}}
    <form id="form-login" method="post" novalidate class="flex flex-col gap-4">
        <p data-aviso-registro role="status" class="rounded-campo bg-menta px-4 py-3 text-pequeno font-normal" hidden>
            Tu cuenta está lista. Inicia sesión.
        </p>
        <p data-error-general role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

        <x-campo etiqueta="Correo" name="email" type="email" autocomplete="email" placeholder="tu@correo.com" required />
        <x-campo etiqueta="Contraseña" name="password" type="password" autocomplete="current-password" required />

        <x-boton type="submit" class="mt-2 self-start">Iniciar sesión</x-boton>
    </form>
@endsection

@section('pie')
    ¿No tienes cuenta?
    <x-boton variante="enlace" href="{{ route('registro') }}">Crear cuenta</x-boton>
@endsection
