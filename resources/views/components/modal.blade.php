{{--
| Ventana modal con <dialog> nativo (Esc y el foco los maneja el navegador).
| <x-boton data-abrir-modal="nuevo-chat">Nuevo chat</x-boton>
| <x-modal id="nuevo-chat" titulo="Nuevo chat" descripcion="Busca a alguien por nombre o correo">
|     ...contenido...
|     <x-slot:pie> <x-boton variante="secundario" :flecha="false" data-cerrar-modal>Cancelar</x-boton> ... </x-slot:pie>
| </x-modal>
| Desde JS: document.getElementById('nuevo-chat').showModal() / .close()
--}}
@props(['id', 'titulo', 'descripcion' => null])

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-titulo"
    {{ $attributes->class([
        'm-auto w-[min(100%-2rem,32rem)] rounded-tarjeta bg-papel p-0 text-tinta',
        'backdrop:bg-tinta/35 backdrop:backdrop-blur-[2px] open:motion-safe:animate-aparecer',
    ]) }}
>
    <div class="p-6 sm:p-8">
        <header class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 id="{{ $id }}-titulo" class="text-subtitulo">{{ $titulo }}</h2>
                @if ($descripcion)
                    <p class="mt-1 text-pequeno text-gris">{{ $descripcion }}</p>
                @endif
            </div>
            <x-boton-icono icono="cerrar" etiqueta="Cerrar" tamano="sm" variante="fantasma" class="-mt-1 -mr-2" data-cerrar-modal />
        </header>

        {{ $slot }}

        @isset($pie)
            <footer class="mt-8 flex flex-wrap items-center justify-end gap-3">{{ $pie }}</footer>
        @endisset
    </div>
</dialog>
