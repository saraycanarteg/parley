{{--
| Texto de presencia junto al nombre: "en línea" o "últ. vez hace 5 min" (Jeancarlo).
| <x-ultima-conexion :usuario-id="$u->id" :en-linea="$enLinea" :ultima-conexion="$u->ultima_conexion" />
|
| Para que el punto del avatar cambie en vivo, el avatar lleva data-presencia-de con el mismo id:
| <x-avatar :nombre="$u->nombre" :color="$u->color_avatar" :en-linea="false" data-presencia-de="{{ $u->id }}" />
|
| presencia.js actualiza los dos al conectarse o desconectarse el usuario, y el texto cada minuto.
| En listas que arma el JavaScript basta con poner los mismos atributos: se completan solos.
--}}
@props(['usuarioId', 'enLinea' => false, 'ultimaConexion' => null])

@php
    $momento = $ultimaConexion ? \Illuminate\Support\Carbon::parse($ultimaConexion) : null;

    $texto = match (true) {
        (bool) $enLinea => 'en línea',
        $momento === null => '',
        $momento->diffInMinutes(now()) < 1 => 'últ. vez hace un momento',
        $momento->diffInMinutes(now()) < 60 => 'últ. vez hace '.(int) $momento->diffInMinutes(now()).' min',
        $momento->diffInHours(now()) < 24 => 'últ. vez hace '.(int) $momento->diffInHours(now()).' h',
        default => 'últ. vez hace '.(int) $momento->diffInDays(now()).((int) $momento->diffInDays(now()) === 1 ? ' día' : ' días'),
    };
@endphp

<span
    data-ultima-conexion-de="{{ $usuarioId }}"
    @if ($momento) data-ultima-conexion="{{ $momento->toIso8601ZuluString() }}" @endif
    {{ $attributes->class(['text-pequeno text-gris']) }}
>{{ $texto }}</span>
