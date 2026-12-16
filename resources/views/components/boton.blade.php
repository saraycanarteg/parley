{{--
| Botón píldora de la guía.
| <x-boton>Guardar</x-boton>                                   primario: tinta con círculo limón
| <x-boton variante="secundario" href="/chats">Ver</x-boton>    borde tinta; con href es un <a>
| <x-boton variante="enlace" href="#">Ver todo</x-boton>        texto subrayado con flecha
| <x-boton type="submit" :flecha="false">Entrar</x-boton>
--}}
@props(['variante' => 'primario', 'href' => null, 'type' => 'button', 'flecha' => true, 'icono' => 'flecha-derecha'])

@php
    $tag = $href ? 'a' : 'button';

    $clases = match ($variante) {
        'secundario' => 'rounded-full border-[1.5px] border-tinta text-tinta hover:-translate-y-0.5 hover:bg-papel active:translate-y-0',
        'enlace' => 'gap-2 py-1 text-tinta underline decoration-1 underline-offset-4 hover:decoration-2',
        default => 'rounded-full bg-tinta text-papel hover:-translate-y-0.5 active:translate-y-0',
    };

    $relleno = match (true) {
        $variante === 'enlace' => '',
        $flecha => 'py-1.5 pr-1.5 pl-6',
        default => 'px-6 py-2.5',
    };
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->class([
        'group inline-flex items-center justify-center gap-4 text-pequeno font-medium whitespace-nowrap transition duration-200 ease-suave',
        'disabled:pointer-events-none disabled:opacity-40 aria-disabled:pointer-events-none aria-disabled:opacity-40',
        $clases,
        $relleno,
    ]) }}
>
    <span>{{ $slot }}</span>

    @if ($flecha && $variante === 'enlace')
        <x-icono :nombre="$icono" class="size-4 transition duration-200 ease-suave group-hover:translate-x-0.5" grosor="2" />
    @elseif ($flecha)
        <span class="grid size-8 place-items-center rounded-full bg-limon text-tinta transition duration-200 ease-suave group-hover:translate-x-0.5" aria-hidden="true">
            <x-icono :nombre="$icono" class="size-4" grosor="2.2" />
        </span>
    @endif
</{{ $tag }}>
