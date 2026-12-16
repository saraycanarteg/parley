import { api } from './api';

const ESPERA_MS = 300;

const pendientes = { entregado: new Map(), leido: new Map() };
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
            if (tipo === 'entregado' && (pendientes.leido.get(conversacionId) ?? 0) >= seq) {
                continue;
            }

            api.post(`/conversaciones/${conversacionId}/${tipo}`, { hastaSeq: seq }).catch(() => {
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
