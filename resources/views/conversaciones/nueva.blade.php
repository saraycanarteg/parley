{{--
| Modal de nuevo chat y nuevo grupo (Danny). Lo maneja resources/js/conversaciones.js.
| - Chat: se busca a una persona (GET /usuarios?q=) y al elegirla se abre el chat (POST /conversaciones).
| - Grupo: nombre, y cada persona elegida queda como un chip cielo; con 2 o más se crea (POST /grupos).
--}}
<x-modal id="nueva-conversacion" titulo="Nueva conversación" descripcion="Busca a alguien por nombre de usuario o correo." data-nueva-conversacion>
    <div class="flex flex-col gap-5">
        <div class="flex gap-2" role="group" aria-label="Tipo de conversación">
            <button type="button" data-modo="chat" aria-pressed="true" class="rounded-full border border-borde px-4 py-1.5 text-pequeno font-medium transition hover:border-tinta aria-pressed:border-tinta aria-pressed:bg-tinta aria-pressed:text-papel">Chat</button>
            <button type="button" data-modo="grupo" aria-pressed="false" class="rounded-full border border-borde px-4 py-1.5 text-pequeno font-medium transition hover:border-tinta aria-pressed:border-tinta aria-pressed:bg-tinta aria-pressed:text-papel">Grupo</button>
        </div>

        <div data-solo-grupo hidden>
            <x-campo etiqueta="Nombre del grupo" name="nombre-grupo" maxlength="80" autocomplete="off" placeholder="Equipo Distribuidas" />
        </div>

        <x-campo etiqueta="Buscar personas" name="buscar-personas" type="search" maxlength="50" autocomplete="off" placeholder="nombre de usuario o correo" />

        <div data-solo-grupo hidden>
            <p class="etiqueta mb-2 text-gris">En el grupo <span data-cuenta-seleccionados>(0)</span></p>
            <div data-seleccionados class="flex min-h-9 flex-wrap gap-2" aria-live="polite">
                <p data-sin-seleccionados class="text-pequeno text-gris">Elige al menos 2 personas.</p>
            </div>
        </div>

        <div>
            <p data-estado-busqueda class="text-pequeno text-gris" aria-live="polite">Escribe al menos 2 caracteres para buscar.</p>
            <ul data-resultados-personas class="-mx-2 mt-2 flex max-h-64 flex-col gap-1 overflow-y-auto"></ul>
        </div>

        <p data-error-conversacion class="flex items-center gap-2 text-pequeno font-normal" role="alert" hidden>
            <span class="grid size-5 shrink-0 place-items-center rounded-full bg-rosa" aria-hidden="true">
                <x-icono nombre="alerta" class="size-3.5" grosor="2" />
            </span>
            <span data-texto></span>
        </p>
    </div>

    <x-slot:pie>
        <x-boton variante="secundario" :flecha="false" data-cerrar-modal>Cancelar</x-boton>
        <x-boton data-crear-grupo disabled hidden>Crear grupo</x-boton>
    </x-slot:pie>
</x-modal>
