{{--
| Interruptor encendido / apagado (checkbox con role="switch"). Pista menta al encenderse.
| <x-interruptor etiqueta="Cuenta activa" name="activa" checked />
| <x-interruptor etiqueta="Suspender a Dome" name="suspender" :ocultar-etiqueta="true" />
--}}
@props(['etiqueta', 'name', 'id' => null, 'ocultarEtiqueta' => false])

@php($id ??= $name)

<label for="{{ $id }}" class="inline-flex cursor-pointer items-center gap-3 select-none has-disabled:cursor-not-allowed has-disabled:opacity-50">
    <input id="{{ $id }}" type="checkbox" role="switch" name="{{ $name }}" value="1" {{ $attributes->class(['peer sr-only']) }}>

    <span aria-hidden="true" class="relative h-8 w-14 shrink-0 rounded-full bg-borde shadow-[inset_0_0_0_1px_rgb(17_17_17/0.06)] transition-colors duration-200 peer-checked:bg-menta peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tinta after:absolute after:top-1 after:left-1 after:size-6 after:rounded-full after:bg-papel after:shadow-[0_1px_3px_rgb(17_17_17/0.2)] after:transition-transform after:duration-300 after:ease-suave peer-checked:after:translate-x-6"></span>

    <span @class(['text-pequeno font-normal', 'sr-only' => $ocultarEtiqueta])>{{ $etiqueta }}</span>
</label>
