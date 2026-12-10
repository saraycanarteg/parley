// Aviso de "escribiendo…" (Jeancarlo). Usa whisper: el evento client-escribiendo va de un
// navegador a los demás por Reverb, sin pasar por Laravel ni guardarse en la base.
//
//   realtime.escucharConversacion(7);          // al abrir el chat
//   campo.addEventListener('input', () => escribiendo.avisar(7));
//   escribiendo.parar(7);                      // al enviar el mensaje
//   escribiendo.alCambiar(({ conversacionId, usuarioId, nombre, escribiendo }) => { ... });
//
// Se envía como máximo un aviso cada 2 s, y si no llega otro en 5 s se apaga solo
// (por si el otro cerró la pestaña sin avisar).

import { sesion } from './api';
import { realtime } from './realtime';

export const INTERVALO_MS = 2000;
export const APAGAR_MS = 5000;

const ultimoAviso = new Map(); // conversacionId -> momento del último whisper enviado
const apagadores = new Map(); // "conversacion:usuario" -> setTimeout
const oyentes = new Set();

function notificar(cambio) {
    oyentes.forEach((fn) => fn(cambio));
}

function recibido({ conversacionId, usuarioId, nombre, escribiendo }) {
    if (usuarioId === sesion.usuario()?.id) {
        return; // otra pestaña del mismo usuario
    }

    const clave = `${conversacionId}:${usuarioId}`;
    clearTimeout(apagadores.get(clave));

    if (escribiendo === false) {
        apagadores.delete(clave);
        notificar({ conversacionId, usuarioId, nombre, escribiendo: false });
        return;
    }

    apagadores.set(clave, setTimeout(() => {
        apagadores.delete(clave);
        notificar({ conversacionId, usuarioId, nombre, escribiendo: false });
    }, APAGAR_MS));

    notificar({ conversacionId, usuarioId, nombre, escribiendo: true });
}

realtime.on('escribiendo.whisper', recibido);

function datosPropios(escribiendo) {
    const usuario = sesion.usuario();

    return { usuarioId: usuario?.id, nombre: usuario?.nombre, escribiendo };
}

export const escribiendo = {
    /** Llamar en cada tecla: solo sale un whisper cada 2 s. */
    avisar(conversacionId) {
        const ahora = Date.now();

        if (ahora - (ultimoAviso.get(conversacionId) ?? 0) < INTERVALO_MS) {
            return;
        }

        ultimoAviso.set(conversacionId, ahora);
        realtime.susurrar(conversacionId, 'escribiendo', datosPropios(true));
    },

    /** Al enviar o borrar todo: el aviso se apaga ya, sin esperar los 5 s. */
    parar(conversacionId) {
        if (!ultimoAviso.has(conversacionId)) {
            return;
        }

        ultimoAviso.delete(conversacionId);
        realtime.susurrar(conversacionId, 'escribiendo', datosPropios(false));
    },

    /** fn({ conversacionId, usuarioId, nombre, escribiendo }). Devuelve una función para dejar de escuchar. */
    alCambiar(fn) {
        oyentes.add(fn);

        return () => oyentes.delete(fn);
    },
};

// <x-escribiendo>: "Ana está escribiendo…" o "Ana y Beto están escribiendo…"
const quienesEscriben = new Map(); // conversacionId -> Map(usuarioId -> nombre)

function frase(nombres) {
    if (nombres.length === 1) {
        return `${nombres[0]} está escribiendo…`;
    }

    if (nombres.length === 2) {
        return `${nombres[0]} y ${nombres[1]} están escribiendo…`;
    }

    return 'Varias personas están escribiendo…';
}

escribiendo.alCambiar(({ conversacionId, usuarioId, nombre, escribiendo: activo }) => {
    if (!quienesEscriben.has(conversacionId)) {
        quienesEscriben.set(conversacionId, new Map());
    }

    const personas = quienesEscriben.get(conversacionId);

    if (activo) {
        personas.set(usuarioId, nombre ?? 'Alguien');
    } else {
        personas.delete(usuarioId);
    }

    document.querySelectorAll(`[data-escribiendo-en="${conversacionId}"]`).forEach((aviso) => {
        aviso.hidden = personas.size === 0;
        aviso.querySelector('[data-texto]').textContent = personas.size === 0 ? '' : frase([...personas.values()]);
    });
});

window.escribiendo = escribiendo;
