{{--
| Avatar: foto redonda o mancha del color del usuario con ojos.
| <x-avatar :nombre="$u->nombre" :color="$u->color_avatar" :foto="$u->foto_url" tamano="md" />
| :en-linea="true|false" agrega el punto de presencia (menta en línea, borde desconectado).
| Tamaños: sm 36 px, md 48 px, lg 64 px, xl 112 px.
--}}
@props(['nombre' => '', 'color' => 'limon', 'foto' => null, 'tamano' => 'md', 'enLinea' => null])

@php
    $color = $color instanceof \BackedEnum ? $color->value : $color;

    $relleno = match ($color) {
        'rosa' => 'fill-rosa',
        'menta' => 'fill-menta',
        'cielo' => 'fill-cielo',
        default => 'fill-limon',
    };

    [$caja, $punto] = match ($tamano) {
        'sm' => ['size-9', 'size-2.5 border-2'],
        'lg' => ['size-16', 'size-4 border-[3px]'],
        'xl' => ['size-28', 'size-6 border-4'],
        default => ['size-12', 'size-3 border-2'],
    };
@endphp

<span {{ $attributes->class(['relative inline-block shrink-0', $caja]) }} role="img" aria-label="{{ $nombre }}{{ $enLinea === null ? '' : ($enLinea ? ', en línea' : ', desconectado') }}">
    @if ($foto)
        <img src="{{ $foto }}" alt="" class="size-full rounded-full object-cover">
    @else
        <svg viewBox="0 0 48 48" class="size-full" aria-hidden="true">
            <path class="{{ $relleno }}" d="M23 2.5c9.5-.8 19 4.3 21.6 13.4 2.5 8.6-1.2 18.4-8.9 23.6-7.6 5.2-18.5 6.6-26.2.6C2.5 34.9.6 25.4 3.2 17.4 5.8 9.2 13.6 3.3 23 2.5Z"/>
            <ellipse cx="24.5" cy="20.5" rx="2.4" ry="3.4" class="fill-tinta" transform="rotate(-8 24.5 20.5)"/>
            <ellipse cx="32" cy="21.2" rx="2.2" ry="3.2" class="fill-tinta" transform="rotate(-5 32 21.2)"/>
        </svg>
    @endif

    @if ($enLinea !== null)
        <span data-presencia @class(['absolute right-0 bottom-0 rounded-full border-papel', $punto, 'bg-menta' => $enLinea, 'bg-borde' => ! $enLinea])></span>
    @endif
</span>
