import { sesion } from './api';
import { realtime } from './realtime';

export const INTERVALO_MS = 2000;
export const APAGAR_MS = 5000;

const ultimoAviso = new Map();
const apagadores = new Map();
const oyentes = new Set();

function notificar(cambio) {
    oyentes.forEach((fn) => fn(cambio));
}

function recibido({ conversacionId, usuarioId, nombre, escribiendo }) {
    if (usuarioId === sesion.usuario()?.id) {
        return;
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
    avisar(conversacionId) {
        const ahora = Date.now();

        if (ahora - (ultimoAviso.get(conversacionId) ?? 0) < INTERVALO_MS) {
            return;
        }

        ultimoAviso.set(conversacionId, ahora);
        realtime.susurrar(conversacionId, 'escribiendo', datosPropios(true));
    },

    parar(conversacionId) {
        if (!ultimoAviso.has(conversacionId)) {
            return;
        }

        ultimoAviso.delete(conversacionId);
        realtime.susurrar(conversacionId, 'escribiendo', datosPropios(false));
    },

    alCambiar(fn) {
        oyentes.add(fn);

        return () => oyentes.delete(fn);
    },
};

const quienesEscriben = new Map();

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
