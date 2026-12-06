@extends('layouts.app')

@section('titulo', 'Guía de estilo')

@php
    $paleta = [
        ['tinta', 'bg-tinta', '#111111', 'Texto y botón primario'],
        ['crema', 'bg-crema border border-borde', '#F7F3EF', 'Fondo'],
        ['limon', 'bg-limon', '#FFE59A', 'Burbuja propia'],
        ['rosa', 'bg-rosa', '#FFB5C1', 'No leídos y errores'],
        ['menta', 'bg-menta', '#B7E1D1', 'En línea y leído'],
        ['cielo', 'bg-cielo', '#A9D3FF', 'Información'],
        ['papel', 'bg-papel border border-borde', '#FFFFFF', 'Tarjetas'],
        ['gris', 'bg-gris', '#6E6A66', 'Texto secundario'],
        ['borde', 'bg-borde', '#E7E1DA', 'Bordes'],
    ];

    $tipografia = [
        ['text-titulo', 'Título', 'Bold · 32 / 44', 'Hola de nuevo.'],
        ['text-subtitulo', 'Subtítulo', 'Medium · 20 / 32', 'Equipo Distribuidas'],
        ['text-cuerpo', 'Cuerpo', 'Regular · 16 / 28', 'Nos vemos mañana a las 9 para la reunión.'],
        ['text-pequeno', 'Pequeño', 'Light · 14 / 24', 'Últ. vez hace 5 min · 10:42'],
    ];

    $iconos = ['inicio', 'mensaje', 'usuario', 'usuarios', 'buscar', 'enviar', 'mas', 'cerrar', 'menu', 'opciones', 'corazon', 'compartir', 'marcador', 'calendario', 'correo', 'ajustes', 'salir', 'check', 'check-doble', 'reloj', 'alerta', 'sin-conexion', 'escudo', 'camara', 'papelera', 'flecha-izquierda', 'flecha-derecha', 'chevron-abajo'];

    $bitacora = [
        ['bg-menta', '06/12 · 10:42', 'login.exitoso · saray'],
        ['bg-limon', '06/12 · 10:40', 'login.fallido · dome (2.º intento)'],
        ['bg-rosa', '06/12 · 09:58', 'acceso.denegado · conversación 7'],
    ];
    // Fragmentos para copiar; se imprimen escapados dentro de <pre>
    $codigo = [
        'botones' => <<<'BLADE'
<x-boton>Guardar</x-boton>
<x-boton variante="secundario" href="/chats">Ver chats</x-boton>
<x-boton variante="enlace" href="#">Ver todo</x-boton>
<x-boton type="submit" :flecha="false">Entrar</x-boton>
BLADE,
        'formularios' => <<<'BLADE'
<x-campo etiqueta="Correo" name="email" type="email" required />
<x-campo etiqueta="Contraseña" name="password" type="password" error="Mínimo 8 caracteres" />
<x-select etiqueta="Nivel" name="nivel" :opciones="['INFO' => 'Información']" />
<x-check etiqueta="Recordarme" name="recordar" />
<x-check tipo="radio" etiqueta="Grupo" name="tipo" value="GRUPO" />
<x-interruptor etiqueta="Cuenta activa" name="activa" checked />
BLADE,
        'chips' => <<<'BLADE'
<x-chip color="cielo">Grupo</x-chip>
<x-chip color="cielo" quitar="Quitar a Dome">Dome</x-chip>   {{-- dispara "chip:quitado" --}}
<x-boton-icono icono="enviar" etiqueta="Enviar" variante="tinta" />
<x-boton-icono icono="mas" etiqueta="Agregar" tamano="sm" :redondo="true" />
BLADE,
        'avatares' => <<<'BLADE'
<x-avatar :nombre="$u->nombre" :color="$u->color_avatar" :foto="$u->foto_url" :en-linea="true" />
<x-mascota color="papel" fondo="limon" :animada="true" class="w-64" />
BLADE,
        'iconos' => <<<'BLADE'
<x-icono nombre="enviar" class="size-5" />
BLADE,
        'modal' => <<<'BLADE'
<x-boton data-abrir-modal="nuevo-chat">Nuevo chat</x-boton>
<x-modal id="nuevo-chat" titulo="Nuevo chat" descripcion="Busca por nombre o correo">
    <x-campo etiqueta="Buscar" name="q" />
    <x-slot:pie>
        <x-boton variante="secundario" :flecha="false" data-cerrar-modal>Cancelar</x-boton>
        <x-boton type="submit">Crear</x-boton>
    </x-slot:pie>
</x-modal>
BLADE,
    ];
@endphp

@section('contenido')
<div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:py-6">

    {{-- Encabezado --}}
    <header class="flex flex-col gap-6 rounded-tarjeta bg-papel p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div class="flex items-center gap-5">
            <x-mascota color="limon" class="w-20 shrink-0" :animada="true" />
            <div>
                <p class="etiqueta text-gris">Parley · Sistema de diseño</p>
                <h1 class="text-titulo">Guía de estilo</h1>
                <p class="text-pequeno text-gris">Copia los componentes desde aquí. Cada uno muestra su código.</p>
            </div>
        </div>
        <x-boton variante="secundario" href="{{ route('inicio') }}" icono="flecha-izquierda">Volver al inicio</x-boton>
    </header>

    <div class="grid items-start gap-4 *:min-w-0 lg:grid-cols-2">

        {{-- Paleta --}}
        <x-tarjeta etiqueta="Paleta" class="lg:col-span-2">
            <ul class="grid grid-cols-3 gap-4 sm:grid-cols-5 lg:grid-cols-9">
                @foreach ($paleta as [$nombre, $clase, $hex, $uso])
                    <li class="flex flex-col gap-2">
                        <span class="h-20 rounded-burbuja {{ $clase }}"></span>
                        <span class="text-pequeno font-medium">{{ $nombre }}</span>
                        <span class="-mt-2 text-etiqueta text-gris">{{ $hex }}</span>
                        <span class="text-etiqueta font-light text-gris">{{ $uso }}</span>
                    </li>
                @endforeach
            </ul>
        </x-tarjeta>

        {{-- Tipografía --}}
        <x-tarjeta etiqueta="Tipografía">
            <div class="mb-6 flex min-w-0 items-end justify-between gap-4 border-b border-borde pb-6">
                <p class="text-[4.5rem] leading-none font-bold">Aa</p>
                <div class="min-w-0 text-right">
                    <p class="text-subtitulo">M PLUS Rounded 1c</p>
                    <p class="text-pequeno break-all text-gris">ABCDEFGHIJKLMNÑOPQRSTUVWXYZ<br>abcdefghijklmnñopqrstuvwxyz 0123456789</p>
                </div>
            </div>
            <dl class="flex flex-col gap-4">
                @foreach ($tipografia as [$clase, $nombre, $medida, $ejemplo])
                    <div class="grid grid-cols-[8.5rem_1fr] items-baseline gap-4">
                        <dt>
                            <span class="block text-pequeno font-medium">{{ $nombre }}</span>
                            <span class="text-etiqueta text-gris">{{ $medida }}</span>
                        </dt>
                        <dd class="{{ $clase }} truncate">{{ $ejemplo }}</dd>
                    </div>
                @endforeach
                <div class="grid grid-cols-[8.5rem_1fr] items-baseline gap-4">
                    <dt>
                        <span class="block text-pequeno font-medium">Etiqueta</span>
                        <span class="text-etiqueta text-gris">Medium · 12</span>
                    </dt>
                    <dd class="etiqueta">Conversaciones</dd>
                </div>
            </dl>
        </x-tarjeta>

        {{-- Botones --}}
        <x-tarjeta etiqueta="Botones">
            <div class="flex flex-wrap items-center gap-4">
                <x-boton>Botón primario</x-boton>
                <x-boton variante="secundario">Botón secundario</x-boton>
                <x-boton variante="enlace" href="#">Enlace de texto</x-boton>
                <x-boton :flecha="false">Sin flecha</x-boton>
                <x-boton disabled>Deshabilitado</x-boton>
            </div>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['botones'] }}</pre>
            </details>
        </x-tarjeta>

        {{-- Formularios --}}
        <x-tarjeta etiqueta="Formularios">
            <form class="grid gap-5 sm:grid-cols-2" onsubmit="return false">
                <x-campo etiqueta="Correo" name="email_demo" type="email" placeholder="tu@correo.com" ayuda="Nunca lo mostramos a otros." />
                <x-campo etiqueta="Contraseña" name="clave_demo" type="password" value="123" error="Mínimo 8 caracteres, una mayúscula y un número." />
                <x-select etiqueta="Nivel" name="nivel_demo" :opciones="['INFO' => 'Información', 'ADVERTENCIA' => 'Advertencia', 'ERROR' => 'Error']" />
                <div class="flex flex-col gap-3 sm:pt-8">
                    <x-check etiqueta="Recordarme en este equipo" name="recordar_demo" checked />
                    <div class="flex flex-wrap gap-5">
                        <x-check tipo="radio" etiqueta="Individual" name="tipo_demo" value="INDIVIDUAL" checked />
                        <x-check tipo="radio" etiqueta="Grupo" name="tipo_demo" value="GRUPO" />
                    </div>
                    <x-interruptor etiqueta="Cuenta activa" name="activa_demo" checked />
                </div>
            </form>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['formularios'] }}</pre>
            </details>
        </x-tarjeta>

        {{-- Chips y botones de icono --}}
        <x-tarjeta etiqueta="Chips y botones de icono">
            <div class="flex flex-wrap items-center gap-2">
                <x-chip color="limon">Tiempo real</x-chip>
                <x-chip color="rosa">3 sin leer</x-chip>
                <x-chip color="menta">En línea</x-chip>
                <x-chip color="cielo" quitar="Quitar a Dome">Dome</x-chip>
                <x-chip color="papel">Borrador</x-chip>
                <x-boton-icono icono="mas" etiqueta="Agregar" tamano="sm" :redondo="true" />
            </div>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-boton-icono icono="corazon" etiqueta="Me gusta" />
                <x-boton-icono icono="compartir" etiqueta="Compartir" />
                <x-boton-icono icono="marcador" etiqueta="Guardar" />
                <x-boton-icono icono="enviar" etiqueta="Enviar" variante="tinta" />
                <x-boton-icono icono="buscar" etiqueta="Buscar" variante="limon" />
                <x-boton-icono icono="menu" etiqueta="Menú" variante="tinta" :redondo="true" />
                <x-boton-icono icono="opciones" etiqueta="Más opciones" variante="fantasma" />
            </div>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['chips'] }}</pre>
            </details>
        </x-tarjeta>

        {{-- Avatares y mascota --}}
        <x-tarjeta etiqueta="Avatares y mascota">
            <div class="flex flex-wrap items-end gap-4">
                <x-avatar nombre="Saray" color="limon" tamano="xl" />
                <x-avatar nombre="Dome" color="rosa" tamano="lg" :en-linea="true" />
                <x-avatar nombre="Danny" color="menta" :en-linea="false" />
                <x-avatar nombre="Jeancarlo" color="cielo" tamano="sm" :en-linea="true" />
                <x-avatar nombre="Con foto" :foto="asset('img/mascota.svg')" class="bg-cielo rounded-full" tamano="lg" />
            </div>
            <div class="mt-6 grid grid-cols-4 gap-3">
                <x-mascota color="crema" fondo="limon" class="w-full" />
                <x-mascota color="rosa" class="w-full" />
                <x-mascota color="menta" class="w-full" />
                <x-mascota color="cielo" fondo="rosa" class="w-full" />
            </div>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['avatares'] }}</pre>
            </details>
        </x-tarjeta>

        {{-- Iconos --}}
        <x-tarjeta etiqueta="Iconos · Lucide, trazo 1,5">
            <ul class="grid grid-cols-4 gap-x-2 gap-y-5 sm:grid-cols-7">
                @foreach ($iconos as $icono)
                    <li class="flex flex-col items-center gap-2 text-center">
                        <x-icono :nombre="$icono" class="size-6" />
                        <span class="text-[0.625rem] leading-tight text-gris">{{ $icono }}</span>
                    </li>
                @endforeach
            </ul>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['iconos'] }}</pre>
            </details>
        </x-tarjeta>

        {{-- Tarjetas --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <x-tarjeta etiqueta="Bitácora" enlace="#" texto-enlace="Ver todo">
                <ul class="flex flex-col divide-y divide-borde">
                    @foreach ($bitacora as [$punto, $fecha, $texto])
                        <li class="flex items-start gap-3 py-3 first:pt-0">
                            <span class="mt-2 size-2.5 shrink-0 rounded-full {{ $punto }}"></span>
                            <span>
                                <span class="block text-etiqueta text-gris">{{ $fecha }}</span>
                                <span class="text-pequeno font-normal">{{ $texto }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-tarjeta>

            <x-tarjeta color="limon" class="relative flex min-h-56 flex-col justify-end overflow-hidden">
                <x-mascota color="papel" class="absolute -top-6 -right-6 w-36" />
                <p class="etiqueta">Sin chats todavía</p>
                <p class="mt-1 text-subtitulo leading-snug">Escríbele a<br>alguien nuevo.</p>
                <x-boton-icono icono="flecha-derecha" etiqueta="Nuevo chat" variante="fantasma" :redondo="true" class="mt-4 ml-auto bg-papel" data-abrir-modal="modal-demo" />
            </x-tarjeta>
        </div>

        {{-- Burbujas y modal --}}
        <x-tarjeta etiqueta="Burbujas de chat y modal">
            <div class="flex flex-col gap-2 rounded-burbuja bg-crema p-4">
                <div class="flex items-end gap-2">
                    <x-avatar nombre="Dome" color="rosa" tamano="sm" />
                    <p class="max-w-[75%] rounded-burbuja rounded-bl-md bg-papel px-4 py-2.5 text-cuerpo">¿Ya está la base en develop?</p>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <p class="max-w-[75%] rounded-burbuja rounded-br-md bg-limon px-4 py-2.5 text-cuerpo">Sí, ya la pueden clonar 🙌</p>
                    <span class="flex items-center gap-1 text-etiqueta text-gris">10:42 <x-icono nombre="check-doble" class="size-4" grosor="2" /></span>
                </div>
            </div>
            <x-boton class="mt-6" data-abrir-modal="modal-demo">Abrir modal</x-boton>
            <details class="mt-6">
                <summary class="etiqueta cursor-pointer text-gris">Ver código</summary>
                <pre class="mt-3 overflow-x-auto rounded-campo bg-crema p-4 text-etiqueta font-normal tracking-normal">{{ $codigo['modal'] }}</pre>
            </details>
        </x-tarjeta>
    </div>

    <x-modal id="modal-demo" titulo="Nuevo chat" descripcion="Busca a alguien por su nombre de usuario o correo.">
        <x-campo etiqueta="Buscar persona" name="buscar_demo" placeholder="dome, danny@parley.test…" />
        <div class="mt-4 flex flex-wrap gap-2">
            <x-chip color="cielo" quitar="Quitar a Danny">Danny</x-chip>
            <x-chip color="cielo" quitar="Quitar a Jeancarlo">Jeancarlo</x-chip>
        </div>
        <x-slot:pie>
            <x-boton variante="secundario" :flecha="false" data-cerrar-modal>Cancelar</x-boton>
            <x-boton data-cerrar-modal>Crear chat</x-boton>
        </x-slot:pie>
    </x-modal>
</div>
@endsection
