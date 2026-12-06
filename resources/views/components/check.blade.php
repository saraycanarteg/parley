{{--
| Casilla o botón de opción; se rellenan de tinta al marcarse.
| <x-check etiqueta="Recordarme" name="recordar" />
| <x-check tipo="radio" etiqueta="Grupo" name="tipo" value="GRUPO" checked />
--}}
@props(['etiqueta', 'name', 'tipo' => 'checkbox', 'value' => '1', 'id' => null])

@php($id ??= $name.'-'.$value)

<label for="{{ $id }}" class="inline-flex cursor-pointer items-center gap-3 text-pequeno font-normal select-none has-disabled:cursor-not-allowed has-disabled:opacity-50">
    <input id="{{ $id }}" type="{{ $tipo }}" name="{{ $name }}" value="{{ $value }}" {{ $attributes->class(['peer sr-only']) }}>

    @if ($tipo === 'radio')
        <span class="grid size-5 place-items-center rounded-full border-[1.5px] border-tinta bg-papel transition peer-checked:*:scale-100 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tinta" aria-hidden="true">
            <span class="size-2.5 scale-0 rounded-full bg-tinta transition duration-200 ease-suave"></span>
        </span>
    @else
        <span class="grid size-5 place-items-center rounded-[5px] border-[1.5px] border-tinta bg-papel text-papel transition peer-checked:bg-tinta peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tinta" aria-hidden="true">
            <x-icono nombre="check" class="size-3.5" grosor="3" />
        </span>
    @endif

    <span>{{ $etiqueta }}</span>
</label>
