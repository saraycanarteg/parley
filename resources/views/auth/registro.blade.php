@extends('auth.marco')

@section('titulo', 'Crear cuenta')
@section('color-mascota', 'rosa')
@section('encabezado', 'Crea tu cuenta.')
@section('bajada', 'Solo toma un minuto.')

@php
    // Las mismas reglas que valida RegistroRequest; auth.js las marca mientras se escribe
    $reglas = [
        'largo' => 'Al menos 8 caracteres',
        'mayuscula' => 'Una letra mayúscula',
        'numero' => 'Un número',
    ];
@endphp

@section('formulario')
    <form id="form-registro" method="post" novalidate class="flex flex-col gap-2">
        <p data-error-general role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden></p>

        <x-campo etiqueta="Nombre" name="nombre" autocomplete="name" maxlength="80" required class="!py-1.5" />
        <x-campo etiqueta="Nombre de usuario" name="nombreUsuario" autocomplete="username" autocapitalize="none" maxlength="30" ayuda="Letras sin tilde, números, punto o guion bajo." ayuda-clase="text-xs font-normal text-[#514e49]" required class="!py-1.5" />
        <x-campo etiqueta="Correo" name="email" type="email" autocomplete="email" placeholder="tu@correo.com" required class="!py-1.5 placeholder:text-pequeno placeholder:font-normal" />
        <x-campo etiqueta="Contraseña" name="password" type="password" autocomplete="new-password" maxlength="72" required class="!py-1.5" />

        <ul class="flex flex-wrap items-center gap-x-4 gap-y-1" aria-label="Requisitos de la contraseña" aria-live="polite">
            @foreach ($reglas as $regla => $texto)
                <li data-regla="{{ $regla }}" data-cumplida="false" class="group flex items-center gap-1.5 text-xs font-normal text-[#514e49]">
                    <span class="grid size-4 shrink-0 place-items-center rounded-full border border-borde bg-papel text-transparent transition group-data-[cumplida=true]:border-menta group-data-[cumplida=true]:bg-menta group-data-[cumplida=true]:text-tinta" aria-hidden="true">
                        <x-icono nombre="check" class="size-2.5" grosor="3" />
                    </span>
                    {{ $texto }}
                    <span data-estado class="sr-only">pendiente</span>
                </li>
            @endforeach
        </ul>

        {{-- Lo activa auth.js cuando ya puede atender el envío (ver login.blade.php) --}}
        <x-boton type="submit" class="mt-1 w-full max-w-sm self-center justify-center" disabled>Crear cuenta</x-boton>
    </form>
@endsection

@section('pie')
    ¿Ya tienes cuenta?
    <x-boton variante="enlace" href="{{ route('login') }}">Iniciar sesión</x-boton>
@endsection
