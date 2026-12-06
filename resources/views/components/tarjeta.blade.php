{{--
| Tarjeta de la guía: radio 24, sin sombra, relleno 24.
| <x-tarjeta etiqueta="Conversaciones" enlace="/chats" texto-enlace="Ver todas"> ... </x-tarjeta>
| <x-tarjeta color="limon"> ... </x-tarjeta>
--}}
@props(['etiqueta' => null, 'enlace' => null, 'textoEnlace' => 'Ver todo', 'color' => 'papel'])

@php
    $fondo = match ($color) {
        'limon' => 'bg-limon',
        'rosa' => 'bg-rosa',
        'menta' => 'bg-menta',
        'cielo' => 'bg-cielo',
        'crema' => 'bg-crema',
        default => 'bg-papel',
    };
@endphp

<section {{ $attributes->class(['rounded-tarjeta p-6', $fondo]) }}>
    @if ($etiqueta || $enlace)
        <header class="mb-5 flex items-center justify-between gap-4">
            @if ($etiqueta)
                <h2 class="etiqueta">{{ $etiqueta }}</h2>
            @endif
            @if ($enlace)
                <a href="{{ $enlace }}" class="group ml-auto inline-flex items-center gap-2 text-etiqueta font-medium">
                    {{ $textoEnlace }}
                    <span class="grid size-6 place-items-center rounded-full bg-limon transition group-hover:translate-x-0.5" aria-hidden="true">
                        <x-icono nombre="flecha-derecha" class="size-3" grosor="2.6" />
                    </span>
                </a>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
