{{--
| Adonde vuelve el navegador después de entrar con Google. auth.js lee la sesión del fragmento (#),
| la guarda y entra a la app. Si no hay sesión, avisa y ofrece volver al inicio de sesión.
--}}
@extends('auth.marco')

@section('titulo', 'Entrando con Google')
@section('encabezado', 'Un momento…')
@section('bajada', 'Estamos terminando de iniciar tu sesión.')

@section('formulario')
    <div id="retorno-google" class="flex flex-col gap-4">
        <output data-retorno-espera class="block text-cuerpo">Entrando con Google…</output>

        <p data-retorno-error role="alert" class="rounded-campo bg-rosa px-4 py-3 text-pequeno font-normal" hidden>
            No pudimos terminar el inicio de sesión con Google.
        </p>
        <x-boton data-retorno-error variante="enlace" href="{{ route('login') }}" hidden>Volver al inicio de sesión</x-boton>
    </div>
@endsection

@section('pie')
@endsection
