{{-- Enlace a la administración (Danny): admin.js lo pone en la barra de la lista de chats si el usuario es administrador --}}
<template id="plantilla-enlace-admin">
    <x-boton-icono icono="escudo" etiqueta="Administración" variante="fantasma" tamano="sm" href="{{ route('admin') }}" data-enlace-admin />
</template>
