// Ticks de estado de los mensajes propios (Jeancarlo).
//
// Cada participante tiene dos cursores (entregadoHastaSeq y leidoHastaSeq). Un mensaje propio:
//   - está leído cuando TODOS los demás tienen leidoHastaSeq >= su seq;
//   - está entregado cuando todos los demás tienen entregadoHastaSeq >= su seq;
//   - si no, está enviado.
//
//   ticks.usarCursores(conversacionId, [{ usuarioId, entregadoHastaSeq, leidoHastaSeq }, ...]);
//   // y en cada burbuja propia: <x-ticks> o los mismos atributos (data-ticks, data-conversacion, data-seq)
//
// Los avisos mensaje.estado actualizan los cursores y repintan los ticks solos.

import { sesion } from './api';
import { realtime } from './realtime';

const TEXTOS = { enviado: 'Enviado', entregado: 'Entregado', leido: 'Leído' };

const cursores = new Map(); // conversacionId -> Map(usuarioId -> { entregadoHastaSeq, leidoHastaSeq })

/** Estado de un mensaje propio con este seq, según los cursores de los demás. */
export function estadoDe(conversacionId, seq, yo = sesion.usuario()?.id) {
    const demas = [...(cursores.get(Number(conversacionId))?.entries() ?? [])]
        .filter(([usuarioId]) => usuarioId !== yo)
        .map(([, cursor]) => cursor);

    if (demas.length === 0) {
        return 'enviado';
    }

    if (demas.every((c) => c.leidoHastaSeq >= seq)) {
        return 'leido';
    }

    return demas.every((c) => c.entregadoHastaSeq >= seq) ? 'entregado' : 'enviado';
}

function pintar(elemento) {
    const estado = estadoDe(elemento.dataset.conversacion, Number(elemento.dataset.seq));
    elemento.dataset.estado = estado;
    elemento.setAttribute('aria-label', TEXTOS[estado]);
    elemento.querySelector('[data-tick-path]').setAttribute(
        'd',
        estado === 'enviado' ? 'm3 8.5 3 3 7-7' : 'm1.5 8.5 3 3 7-7M8.5 11.5l7-7',
    );
    elemento.classList.toggle('bg-menta', estado === 'leido');
    elemento.classList.toggle('text-tinta', estado === 'leido');
}

function repintar(conversacionId) {
    document.querySelectorAll(`[data-ticks][data-conversacion="${conversacionId}"]`).forEach(pintar);
}

export const ticks = {
    /** Cursores iniciales de los participantes (por ejemplo, al abrir el chat). */
    usarCursores(conversacionId, lista) {
        const id = Number(conversacionId);
        cursores.set(id, new Map(lista.map((c) => [c.usuarioId, {
            entregadoHastaSeq: c.entregadoHastaSeq,
            leidoHastaSeq: c.leidoHastaSeq,
        }])));
        repintar(id);
    },

    /** Repinta los ticks dentro de `raiz` (por ejemplo, después de agregar burbujas). */
    repintar(raiz = document) {
        raiz.querySelectorAll('[data-ticks]').forEach(pintar);
    },

    estadoDe,
};

realtime.on('mensaje.estado', ({ conversacionId, usuarioId, entregadoHastaSeq, leidoHastaSeq }) => {
    if (!cursores.has(conversacionId)) {
        cursores.set(conversacionId, new Map());
    }

    const anterior = cursores.get(conversacionId).get(usuarioId) ?? { entregadoHastaSeq: 0, leidoHastaSeq: 0 };

    // Los cursores nunca retroceden, aunque un aviso llegue tarde
    cursores.get(conversacionId).set(usuarioId, {
        entregadoHastaSeq: Math.max(anterior.entregadoHastaSeq, entregadoHastaSeq),
        leidoHastaSeq: Math.max(anterior.leidoHastaSeq, leidoHastaSeq),
    });
    repintar(conversacionId);
});

window.ticks = ticks;
