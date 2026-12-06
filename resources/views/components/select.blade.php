{{--
| Lista desplegable con la misma forma que x-campo.
| <x-select etiqueta="Nivel" name="nivel" :opciones="['INFO' => 'Información', 'ERROR' => 'Error']" seleccionado="INFO" />
--}}
@props(['etiqueta', 'name', 'opciones' => [], 'seleccionado' => null, 'placeholder' => 'Selecciona una opción', 'id' => null])

@php($id ??= $name)

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-pequeno font-medium">{{ $etiqueta }}</label>

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            {{ $attributes->class([
                'w-full cursor-pointer appearance-none rounded-campo border border-borde bg-papel py-3 pr-12 pl-4 text-cuerpo text-tinta transition',
                'hover:border-gris focus:border-tinta focus:shadow-[0_0_0_1px_var(--color-tinta)] focus-visible:outline-none disabled:opacity-50',
            ]) }}
        >
            @if ($placeholder)
                <option value="" disabled @selected($seleccionado === null)>{{ $placeholder }}</option>
            @endif
            @foreach ($opciones as $valor => $texto)
                <option value="{{ $valor }}" @selected((string) $seleccionado === (string) $valor)>{{ $texto }}</option>
            @endforeach
            {{ $slot }}
        </select>
        <x-icono nombre="chevron-abajo" class="pointer-events-none absolute top-1/2 right-4 size-5 -translate-y-1/2" grosor="2" />
    </div>
</div>
