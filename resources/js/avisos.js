// Avisos tipo toast (Jeancarlo): tarjeta blanca con un chip rosa, abajo de la pantalla.
//
//   avisos.mostrar('No se pudo enviar el mensaje.');
//   avisos.desdeError(error);   // un ErrorApi de api.js: elige el texto según el error
//
// Solos aparecen: el límite de envío de Reverb (4301), la falta de conexión y la cuenta suspendida.

import { realtime } from './realtime';

const DURACION_MS = 5000;
const MAXIMO_VISIBLES = 3;

let contenedor = null;

function caja() {
    if (contenedor) {
        return contenedor;
    }

    contenedor = document.createElement('div');
    contenedor.className = 'pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4';
    document.body.append(contenedor);

    return contenedor;
}

function escapar(texto) {
    const div = document.createElement('div');
    div.textContent = texto;

    return div.innerHTML;
}

export const avisos = {
    /** Muestra un aviso por 5 s. `etiqueta` va en el chip rosa. */
    mostrar(texto, { etiqueta = 'Aviso', urgente = false } = {}) {
        const aviso = document.createElement('div');
        aviso.setAttribute('role', urgente ? 'alert' : 'status');
        aviso.className = 'pointer-events-auto animate-aparecer flex max-w-md items-center gap-3 rounded-tarjeta border border-borde bg-papel py-3 pr-5 pl-3 text-pequeno font-normal text-tinta';
        aviso.innerHTML = `
            <span class="inline-flex shrink-0 items-center rounded-full bg-rosa px-3 py-1 text-etiqueta font-medium">${escapar(etiqueta)}</span>
            <span>${escapar(texto)}</span>`;

        const lista = caja();
        lista.append(aviso);

        // Si se juntan muchos, se va el más viejo
        while (lista.children.length > MAXIMO_VISIBLES) {
            lista.firstElementChild.remove();
        }

        setTimeout(() => aviso.remove(), DURACION_MS);

        return aviso;
    },

    /** Aviso para un ErrorApi de api.js. */
    desdeError(error) {
        if (error?.estado === 0) {
            return avisos.mostrar('No hay conexión con el servidor. Revisa tu red.', { etiqueta: 'Sin conexión' });
        }

        if (error?.estado === 422 && error.errores?.contenido) {
            return avisos.mostrar('El mensaje es demasiado largo: máximo 2 000 caracteres.', { etiqueta: 'Muy largo' });
        }

        if (error?.estado === 429) {
            return avisos.mostrar('Vas muy rápido. Espera un momento antes de enviar más.', { etiqueta: 'Límite' });
        }

        return avisos.mostrar(error?.message ?? 'Ocurrió un error. Intenta otra vez.');
    },
};

// Reverb responde 4301 si se pasan 20 mensajes por segundo, sin cerrar la conexión (RNF-05)
realtime.on('conexion.error', ({ codigo }) => {
    if (codigo === 4301) {
        avisos.mostrar('Vas muy rápido. Espera un momento antes de enviar más.', { etiqueta: 'Límite' });
    }
});

realtime.on('cuenta.suspendida', () => {
    avisos.mostrar('Un administrador suspendió tu cuenta.', { etiqueta: 'Cuenta suspendida', urgente: true });
});

window.addEventListener('offline', () => {
    avisos.mostrar('Te quedaste sin internet. Reconectaremos solos cuando vuelva.', { etiqueta: 'Sin conexión' });
});

window.avisos = avisos;
