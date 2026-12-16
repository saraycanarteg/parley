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
