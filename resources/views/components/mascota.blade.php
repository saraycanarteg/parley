{{--
| La mascota de Parley: una mancha con dos ojos. Logo, estados vacíos y adorno del login.
| <x-mascota class="w-48" />
| <x-mascota color="papel" fondo="limon" :animada="true" class="w-72" />
| Colores: crema, papel, limon, rosa, menta, cielo. fondo agrega la mancha de atrás.
--}}
@props(['color' => 'papel', 'fondo' => null, 'animada' => false])

@php
    $rellenos = [
        'crema' => 'fill-crema',
        'papel' => 'fill-papel',
        'limon' => 'fill-limon',
        'rosa' => 'fill-rosa',
        'menta' => 'fill-menta',
        'cielo' => 'fill-cielo',
    ];
@endphp

<svg viewBox="0 0 240 220" {{ $attributes->class(['h-auto', 'motion-safe:animate-flotar' => $animada]) }} aria-hidden="true" focusable="false">
    @if ($fondo)
        <path class="{{ $rellenos[$fondo] ?? 'fill-limon' }}" d="M156 98c34-9 70 9 79 43 9 33-11 66-45 74-33 8-66-7-77-37-11-31 8-71 43-80Z"/>
    @endif
    <path class="{{ $rellenos[$color] ?? 'fill-papel' }}" d="M104 16C140 8 186 22 204 54c16 28 6 58-16 74-20 14-38 12-60 24-28 16-70 18-94-4C12 128 10 92 24 66 40 36 70 22 104 16Z"/>
    <ellipse cx="126" cy="70" rx="9" ry="13" class="fill-tinta" transform="rotate(-10 126 70)"/>
    <ellipse cx="155" cy="73" rx="8" ry="12" class="fill-tinta" transform="rotate(-6 155 73)"/>
</svg>
