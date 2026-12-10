// Cliente mínimo del protocolo Pusher para las pruebas de carga (Jeancarlo).
// Usa el WebSocket que trae Node 22+, así que no necesita dependencias.
// Corre dentro del contenedor vite, en la red de Docker: llega a reverb:8080 y app:8000.

import { createHash, createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';

function leerEnv() {
    try {
        return Object.fromEntries(
            readFileSync(new URL('../../.env', import.meta.url), 'utf8')
                .split('\n')
                .filter((linea) => /^[A-Z_]+=/.test(linea))
                .map((linea) => {
                    const i = linea.indexOf('=');
                    return [linea.slice(0, i), linea.slice(i + 1).replace(/^"|"$/g, '')];
                }),
        );
    } catch {
        return {};
    }
}

const env = leerEnv();

export const config = {
    appId: env.REVERB_APP_ID ?? 'parley',
    key: env.REVERB_APP_KEY ?? 'parley-local-key',
    secret: env.REVERB_APP_SECRET ?? 'parley-local-secret',
    host: process.env.REVERB_HOST_CARGA ?? 'reverb',
    port: Number(process.env.REVERB_PORT_CARGA ?? 8080),
    // Tráfico dentro de la red de Docker; el TLS lo termina Caddy hacia afuera (docker/caddy/Caddyfile)
    api: process.env.API_CARGA ?? 'http://app:8000/api', // NOSONAR
    // Reverb solo acepta los orígenes de REVERB_ALLOWED_ORIGINS (4009 si no): se envía el del navegador
    origen: process.env.ORIGEN_CARGA ?? 'http://localhost',
};

export const urlSocket = () => `ws://${config.host}:${config.port}/app/${config.key}?protocol=7&client=carga&version=1.0`;

/** Abre un socket y espera pusher:connection_established. */
export function conectar({ timeoutMs = 20000 } = {}) {
    return new Promise((resolve, reject) => {
        const inicio = performance.now();
        const ws = new WebSocket(urlSocket(), { headers: { Origin: config.origen } });
        const temporizador = setTimeout(() => {
            ws.close();
            reject(new Error('timeout al conectar'));
        }, timeoutMs);

        ws.addEventListener('message', function alPrimerMensaje(evento) {
            const datos = JSON.parse(evento.data);

            if (datos.event === 'pusher:connection_established') {
                clearTimeout(temporizador);
                ws.removeEventListener('message', alPrimerMensaje);
                responderPings(ws);
                resolve({ ws, socketId: JSON.parse(datos.data).socket_id, ms: performance.now() - inicio });
            }
        });
        ws.addEventListener('error', () => {
            clearTimeout(temporizador);
            reject(new Error('error al conectar'));
        });
    });
}

/** Reverb envía pusher:ping cada 30 s; si no se responde, cierra la conexión. */
export function responderPings(ws) {
    ws.addEventListener('message', (evento) => {
        if (JSON.parse(evento.data).event === 'pusher:ping') {
            ws.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
        }
    });
}

/** Firma la suscripción como lo haría /api/broadcasting/auth (misma clave secreta). */
export function firmarCanal(socketId, canal, channelData = null) {
    const texto = channelData ? `${socketId}:${canal}:${channelData}` : `${socketId}:${canal}`;

    return `${config.key}:${createHmac('sha256', config.secret).update(texto).digest('hex')}`;
}

/** Se suscribe a un canal privado o de presencia y espera la confirmación. */
export function suscribir(ws, socketId, canal, channelData = null) {
    return new Promise((resolve, reject) => {
        const temporizador = setTimeout(() => reject(new Error(`timeout al suscribirse a ${canal}`)), 20000);

        ws.addEventListener('message', function alConfirmar(evento) {
            const datos = JSON.parse(evento.data);

            if (datos.event === 'pusher_internal:subscription_succeeded' && datos.channel === canal) {
                clearTimeout(temporizador);
                ws.removeEventListener('message', alConfirmar);
                resolve();
            }
        });

        ws.send(JSON.stringify({
            event: 'pusher:subscribe',
            data: { channel: canal, auth: firmarCanal(socketId, canal, channelData), ...(channelData ? { channel_data: channelData } : {}) },
        }));
    });
}

/** Publica un evento por la API HTTP de Reverb, el mismo camino que usa Laravel al difundir. */
export async function publicar(canales, nombre, datos) {
    const cuerpo = JSON.stringify({ name: nombre, channels: canales, data: JSON.stringify(datos) });
    const ruta = `/apps/${config.appId}/events`;
    const parametros = new URLSearchParams({
        auth_key: config.key,
        auth_timestamp: Math.floor(Date.now() / 1000).toString(),
        auth_version: '1.0',
        // El protocolo de Pusher exige body_md5 y Reverb lo vuelve a calcular con md5() para verificar.
        // No protege nada por sí solo: la autenticidad la da la firma HMAC-SHA256 de abajo.
        body_md5: createHash('md5').update(cuerpo).digest('hex'), // NOSONAR
    });
    parametros.sort();
    const firma = createHmac('sha256', config.secret).update(`POST\n${ruta}\n${parametros}`).digest('hex');
    parametros.append('auth_signature', firma);

    const respuesta = await fetch(`http://${config.host}:${config.port}${ruta}?${parametros}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: cuerpo,
    });

    if (!respuesta.ok) {
        throw new Error(`publicar respondió ${respuesta.status}: ${await respuesta.text()}`);
    }
}

/** Percentiles de una lista de tiempos en ms. */
export function resumen(tiempos) {
    if (tiempos.length === 0) {
        return { n: 0 };
    }

    const orden = [...tiempos].sort((a, b) => a - b);
    const p = (q) => orden[Math.min(orden.length - 1, Math.ceil(q * orden.length) - 1)];
    const redondear = (n) => Math.round(n * 10) / 10;

    return {
        n: orden.length,
        min: redondear(orden[0]),
        p50: redondear(p(0.5)),
        p95: redondear(p(0.95)),
        p99: redondear(p(0.99)),
        max: redondear(orden.at(-1)),
    };
}

export const esperar = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
