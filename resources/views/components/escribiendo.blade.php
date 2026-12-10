{{--
| "Ana está escribiendo…" con tres puntos animados (Jeancarlo).
| <x-escribiendo :conversacion-id="$c->id" />
| Empieza oculto; escribiendo.js lo muestra y lo apaga con los whispers de la conversación.
--}}
@props(['conversacionId'])

<p
    data-escribiendo-en="{{ $conversacionId }}"
    aria-live="polite"
    hidden
    {{ $attributes->class(['flex items-center gap-2 text-pequeno text-gris']) }}
>
    <span class="inline-flex items-end gap-0.5" aria-hidden="true">
        <span class="size-1.5 rounded-full bg-gris motion-safe:animate-bounce"></span>
        <span class="size-1.5 rounded-full bg-gris motion-safe:animate-bounce motion-safe:[animation-delay:150ms]"></span>
        <span class="size-1.5 rounded-full bg-gris motion-safe:animate-bounce motion-safe:[animation-delay:300ms]"></span>
    </span>
    <span data-texto></span>
</p>
