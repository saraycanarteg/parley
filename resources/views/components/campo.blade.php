{{--
| Campo de texto con etiqueta, ayuda y error.
| <x-campo etiqueta="Correo" name="email" type="email" autocomplete="email" required />
| El error viene de $errors o de :error. Desde JS: poner aria-invalid="true" en el input
| y el texto en el elemento [data-error-de="email"] (quitarle hidden).
--}}
@props(['etiqueta', 'name', 'type' => 'text', 'id' => null, 'ayuda' => null, 'ayudaClase' => 'text-pequeno text-gris', 'error' => null])

@php
    $id ??= $name;
    $error ??= isset($errors) ? ($errors->first($name) ?: null) : null;
    $describe = trim(($ayuda ? "{$id}-ayuda " : '')."{$id}-error");
@endphp

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-pequeno font-medium">{{ $etiqueta }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        aria-describedby="{{ $describe }}"
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'w-full rounded-campo border border-borde bg-papel px-4 py-3 text-cuerpo text-tinta transition placeholder:text-gris',
            'hover:border-gris focus:border-tinta focus:shadow-[0_0_0_1px_var(--color-tinta)] focus-visible:outline-none',
            'aria-invalid:border-tinta aria-invalid:bg-rosa/15 disabled:cursor-not-allowed disabled:opacity-50',
        ]) }}
    >

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="{{ $ayudaClase }}">{{ $ayuda }}</p>
    @endif

    <p id="{{ $id }}-error" data-error-de="{{ $name }}" class="flex items-center gap-2 text-pequeno font-normal" @unless ($error) hidden @endunless>
        <span class="grid size-5 place-items-center rounded-full bg-rosa" aria-hidden="true">
            <x-icono nombre="alerta" class="size-3.5" grosor="2" />
        </span>
        <span data-texto>{{ $error }}</span>
    </p>
</div>
