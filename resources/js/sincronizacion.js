// Sincronización de pendientes al reconectar (Jeancarlo).
//
// Mientras el WebSocket estuvo caído no llegaron eventos. Cuando vuelve la conexión, se le
// pregunta a GET /api/sync qué mensajes faltan y se avisa con 'mensajes.sincronizados'.
//
//   // El panel de chats dice hasta qué seq tiene cada conversación abierta o en la lista:
//   sincronizacion.usarCursores(() => ({ 5: 40, 9: 3 }));
//   realtime.on('mensajes.sincronizados', ({ mensajes }) => { ... insertar por seq sin duplicados ... });

import { api } from './api';
import { realtime } from './realtime';

const MAXIMO_VUELTAS = 10; // 10 x 500 mensajes; lo demás se ve con el historial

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

        // La siguiente vuelta sigue desde el último seq recibido de cada conversación
        mensajes.forEach(({ conversacionId, seq }) => {
            cursores[conversacionId] = Math.max(cursores[conversacionId] ?? 0, seq);
        });
    }
}

export const sincronizacion = {
    /** fn() devuelve { conversacionId: últimoSeq } de lo que la pantalla ya muestra. */
    usarCursores(fn) {
        obtenerCursores = fn;
    },

    /** Pide lo pendiente. Si ya hay una sincronización en curso, devuelve esa misma. */
    ahora() {
        enCurso ??= sincronizar()
            .catch(() => {
                // Si falla, la próxima reconexión vuelve a intentarlo
            })
            .finally(() => {
                enCurso = null;
            });

        return enCurso;
    },
};

realtime.on('conexion.restablecida', () => sincronizacion.ahora());

window.sincronizacion = sincronizacion;
