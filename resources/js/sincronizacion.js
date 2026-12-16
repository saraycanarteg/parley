import { api } from './api';
import { realtime } from './realtime';

const MAXIMO_VUELTAS = 10;

let obtenerCursores = () => ({});
let enCurso = null;

async function sincronizar() {
    const cursores = { ...obtenerCursores() };

    for (let vuelta = 0; vuelta < MAXIMO_VUELTAS && Object.keys(cursores).length > 0; vuelta++) {
        const parametros = new URLSearchParams();
        Object.entries(cursores).forEach(([conversacionId, seq]) => parametros.append(`desde[${conversacionId}]`, seq));

        const { mensajes, hayMas } = await api.get(`/sync?${parametros}`);

        if (mensajes.length > 0) {
            realtime.emitir('mensajes.sincronizados', { mensajes });
        }

        if (!hayMas) {
            return;
        }

        mensajes.forEach(({ conversacionId, seq }) => {
            cursores[conversacionId] = Math.max(cursores[conversacionId] ?? 0, seq);
        });
    }
}

export const sincronizacion = {
    usarCursores(fn) {
        obtenerCursores = fn;
    },

    ahora() {
        enCurso ??= sincronizar()
            .catch(() => {
            })
            .finally(() => {
                enCurso = null;
            });

        return enCurso;
    },
};

realtime.on('conexion.restablecida', () => sincronizacion.ahora());

window.sincronizacion = sincronizacion;
