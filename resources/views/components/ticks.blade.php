{{--
| Ticks de un mensaje propio (Jeancarlo). Además del color cambian de forma (accesibilidad):
|   enviado   ✓   gris
|   entregado ✓✓  gris
|   leido     ✓✓  sobre una píldora menta
| <x-ticks :conversacion-id="$c->id" :seq="$m->seq" estado="enviado" />
| ticks.js los cambia en vivo con los avisos mensaje.estado.
--}}
@props(['conversacionId', 'seq', 'estado' => 'enviado'])

@php
    $textos = ['enviado' => 'Enviado', 'entregado' => 'Entregado', 'leido' => 'Leído'];
@endphp

<span
    data-ticks
    data-conversacion="{{ $conversacionId }}"
    data-seq="{{ $seq }}"
    data-estado="{{ $estado }}"
    role="img"
    aria-label="{{ $textos[$estado] ?? 'Enviado' }}"
    {{ $attributes->class(['inline-flex h-4 items-center rounded-full px-1 text-gris']) }}
>
    <svg data-variante="enviado" @if ($estado !== 'enviado') hidden @endif viewBox="0 0 16 16" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="m3 8.5 3 3 7-7"/>
    </svg>
    <svg data-variante="entregado" @if ($estado !== 'entregado') hidden @endif viewBox="0 0 20 16" class="h-3.5 w-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="m1.5 8.5 3 3 7-7M8.5 11.5l7-7"/>
    </svg>
    <span data-variante="leido" @if ($estado !== 'leido') hidden @endif class="inline-flex rounded-full bg-menta px-1 text-tinta">
        <svg viewBox="0 0 20 16" class="h-3.5 w-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m1.5 8.5 3 3 7-7M8.5 11.5l7-7"/>
        </svg>
    </span>
</span>
