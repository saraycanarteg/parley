// Prueba 2: un mensaje mal formado no cierra la conexión (RNF-04).
// Envía basura por el socket y después comprueba que sigue abierto y responde a pusher:ping.
// Aparte, un mensaje más grande que max_message_size (4 096 bytes) sí debe cerrarse con 1009:
// es la regla del protocolo, no un fallo.
//
//   docker compose exec vite node tests/carga/2-json-malformado.mjs

import { conectar, esperar } from './pusher-minimo.mjs';

const BASURA = [
    '{no es json',
    '',
    'null',
    '[]',
    '42',
    '{"event": 123}',
    '{"data": {"sin": "evento"}}',
    '{"event": "pusher:subscribe", "data": "no es un objeto"}',
    '{"event": "pusher:subscribe", "data": {"channel": "private-usuario.1", "auth": "firma:falsa"}}',
    '{"event": "client-escribiendo", "channel": "private-conversacion.1", "data": {}}',
    '{"event": "evento-que-no-existe", "data": {}}',
    '\u0000\u0001\u0002',
];

const { ws } = await conectar();
const respuestas = [];
let cerrada = null;

ws.addEventListener('message', (evento) => respuestas.push(JSON.parse(evento.data)));
ws.addEventListener('close', (evento) => {
    cerrada = { code: evento.code, reason: evento.reason };
});

for (const texto of BASURA) {
    ws.send(texto);
}

await esperar(1000);

// Si la conexión sobrevivió, debe contestar un ping con pong
const pong = await new Promise((resolve) => {
    if (ws.readyState !== WebSocket.OPEN) {
        resolve(false);

        return;
    }

    const temporizador = setTimeout(() => resolve(false), 3000);

    ws.addEventListener('message', (evento) => {
        if (JSON.parse(evento.data).event === 'pusher:pong') {
            clearTimeout(temporizador);
            resolve(true);
        }
    });
    ws.send(JSON.stringify({ event: 'pusher:ping', data: {} }));
});

// Mensaje sobredimensionado en otra conexión
const grande = await conectar();
const cierreGrande = await new Promise((resolve) => {
    const temporizador = setTimeout(() => resolve(null), 3000);

    grande.ws.addEventListener('close', (evento) => {
        clearTimeout(temporizador);
        resolve({ code: evento.code, reason: evento.reason });
    });
    grande.ws.send('x'.repeat(5000));
});

const errores = respuestas.filter((r) => r.event === 'pusher:error' || r.event === 'pusher:subscription_error');

console.log(JSON.stringify({
    prueba: 'json malformado',
    enviados: BASURA.length,
    respuestasDeError: errores.length,
    codigos: [...new Set(errores.map((r) => {
        const datos = typeof r.data === 'string' ? JSON.parse(r.data) : r.data;

        return datos?.code ?? datos?.status ?? r.event;
    }))],
    cerrada,
    respondePing: pong,
    sobredimensionado: cierreGrande,
    ok: cerrada === null && pong && cierreGrande?.code === 1009,
}, null, 2));

ws.close();
