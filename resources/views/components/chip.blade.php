{{--
| Chip píldora pastel con texto tinta de 12 px.
| <x-chip color="cielo">Dome</x-chip>
| <x-chip color="cielo" quitar="Quitar a Dome" data-usuario="2">Dome</x-chip>   con botón ×
--}}
@props(['color' => 'limon', 'quitar' => null])

@php
    $fondo = match ($color) {
        'rosa' => 'bg-rosa',
        'menta' => 'bg-menta',
        'cielo' => 'bg-cielo',
        'papel' => 'border border-borde bg-papel',
        'tinta' => 'bg-tinta text-papel',
        default => 'bg-limon',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-etiqueta font-medium tracking-[0.02em] whitespace-nowrap', $fondo, 'pr-1.5' => $quitar]) }}>
    {{ $slot }}
    @if ($quitar)
        <button type="button" data-quitar-chip class="grid size-5 place-items-center rounded-full transition hover:bg-tinta/10" aria-label="{{ $quitar }}">
            <x-icono nombre="cerrar" class="size-3" grosor="2.5" />
        </button>
    @endif
</span>
