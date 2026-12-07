{{--
| Botón cuadrado con icono (48 px, radio 14). La etiqueta es obligatoria: es el texto accesible.
| <x-boton-icono icono="corazon" etiqueta="Me gusta" />
| <x-boton-icono icono="menu" etiqueta="Abrir menú" variante="tinta" :redondo="true" />
| Variantes: borde (por defecto), tinta, limon y fantasma. Tamaños: md y sm.
--}}
@props(['icono', 'etiqueta', 'variante' => 'borde', 'tamano' => 'md', 'redondo' => false, 'href' => null, 'type' => 'button'])

@php
    $tag = $href ? 'a' : 'button';

    $estilo = match ($variante) {
        'tinta' => 'bg-tinta text-papel hover:-translate-y-0.5',
        'limon' => 'bg-limon text-tinta hover:-translate-y-0.5',
        'fantasma' => 'text-tinta hover:bg-crema',
        default => 'border border-borde bg-papel text-tinta hover:border-tinta',
    };

    [$caja, $icono_tamano] = $tamano === 'sm' ? ['size-9', 'size-[1.125rem]'] : ['size-12', 'size-[1.375rem]'];
    $forma = $redondo ? 'rounded-full' : ($tamano === 'sm' ? 'rounded-[0.625rem]' : 'rounded-icono');
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    aria-label="{{ $etiqueta }}"
    title="{{ $etiqueta }}"
    {{ $attributes->class([
        'inline-grid shrink-0 place-items-center transition duration-200 ease-suave active:scale-95 disabled:pointer-events-none disabled:opacity-40',
        $caja, $forma, $estilo,
    ]) }}
>
    <x-icono :nombre="$icono" :class="$icono_tamano" />
</{{ $tag }}>
