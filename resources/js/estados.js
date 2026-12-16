// Estados de los mensajes (Jeancarlo): avisa al servidor hasta qué mensaje llegó o se leyó.
//
//   estados.marcarEntregado(conversacionId, seq);  // el mensaje llegó a este dispositivo
//   estados.marcarLeido(conversacionId, seq);      // el chat está abierto y se vio
//   realtime.on('mensaje.estado', ({ conversacionId, usuarioId, entregadoHastaSeq, leidoHastaSeq }) => { ... });
//
// Si llegan muchos mensajes seguidos, se junta todo en una sola petición por conversación
// con el seq más alto: los cursores del servidor nunca retroceden, así que basta con ese.

import { api } from './api';

const ESPERA_MS = 300;

const pendientes = { entregado: new Map(), leido: new Map() }; // conversacionId -> seq más alto
let temporizador = null;

function anotar(tipo, conversacionId, seq) {
    const actual = pendientes[tipo].get(conversacionId) ?? 0;
    pendientes[tipo].set(conversacionId, Math.max(actual, seq));

    temporizador ??= setTimeout(enviar, ESPERA_MS);
}

function enviar() {
    temporizador = null;

    for (const tipo of ['leido', 'entregado']) {
        for (const [conversacionId, seq] of pendientes[tipo]) {
            // Leer ya marca como entregado: no hace falta mandar las dos
            if (tipo === 'entregado' && (pendientes.leido.get(conversacionId) ?? 0) >= seq) {
                continue;
            }

            api.post(`/conversaciones/${conversacionId}/${tipo}`, { hastaSeq: seq }).catch(() => {
                // Sin conexión: se vuelve a marcar al abrir el chat o al sincronizar
            });
        }
    }

    pendientes.entregado.clear();
    pendientes.leido.clear();
}

export const estados = {
    marcarEntregado: (conversacionId, seq) => anotar('entregado', conversacionId, seq),
    marcarLeido: (conversacionId, seq) => anotar('leido', conversacionId, seq),
};

window.estados = estados;
