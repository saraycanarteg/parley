{{--
| Panel de información del grupo (Danny). Lo maneja resources/js/info-grupo.js.
| Miembros con su avatar y un chip limón para quien lo creó. El creador agrega (buscador de Dome) y
| retira personas; cualquier miembro puede salir del grupo.
--}}
<x-modal id="info-grupo" titulo="Información del grupo" data-info-grupo>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-4">
            <x-avatar color="cielo" tamano="lg" />
            <div class="min-w-0">
                <p data-info-nombre class="truncate text-subtitulo"></p>
                <p data-info-cuenta class="text-pequeno text-gris"></p>
            </div>
        </div>

        <section aria-labelledby="info-miembros-titulo">
            <h3 id="info-miembros-titulo" class="etiqueta mb-2 text-gris">Miembros</h3>
            <ul data-info-miembros class="-mx-2 flex max-h-64 flex-col gap-1 overflow-y-auto"></ul>
        </section>

        <section data-solo-creador aria-labelledby="info-agregar-titulo" hidden>
            <h3 id="info-agregar-titulo" class="etiqueta mb-2 text-gris">Agregar personas</h3>
            <x-campo etiqueta="Buscar personas para agregar" name="agregar-personas" type="search" maxlength="50" autocomplete="off" placeholder="nombre de usuario o correo" />
            <p data-info-estado class="mt-2 text-pequeno text-gris" aria-live="polite"></p>
            <ul data-info-resultados class="-mx-2 mt-1 flex max-h-48 flex-col gap-1 overflow-y-auto"></ul>
        </section>

        <p data-info-error class="flex items-center gap-2 text-pequeno font-normal" role="alert" hidden>
            <span class="grid size-5 shrink-0 place-items-center rounded-full bg-rosa" aria-hidden="true">
                <x-icono nombre="alerta" class="size-3.5" grosor="2" />
            </span>
            <span data-texto></span>
        </p>
    </div>

    <x-slot:pie>
        <x-boton variante="secundario" icono="salir" data-salir-grupo>Salir del grupo</x-boton>
    </x-slot:pie>
</x-modal>

{{-- Botón del encabezado del chat: info-grupo.js lo copia cuando el chat abierto es un grupo --}}
<template id="plantilla-boton-info-grupo">
    <x-boton-icono icono="usuarios" etiqueta="Información del grupo" variante="fantasma" tamano="sm" data-abrir-info-grupo />
</template>
