import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { sesion } from './api';
import { bannerConexion } from './banner-conexion';
import { vigilarReconexion } from './reconexion';

const VERSION_SOBRE = 1;
const MAX_IDS_RECORDADOS = 500;
const REVISAR_TOKEN_MS = 30 * 1000;

const oyentes = new Map();
const idsRecibidos = new Set();
const canales = new Map();
const enLinea = new Set();

let echo = null;
let dejarDeVigilar = () => {};
let revisionToken = null;
let tokenAvisado = null;

function cabeceras() {
    const token = sesion.token();

    return token ? { Authorization: `Bearer ${token}`, Accept: 'application/json' } : { Accept: 'application/json' };
}

function esSobreValido(sobre) {
    return sobre !== null
        && typeof sobre === 'object'
        && typeof sobre.type === 'string'
        && typeof sobre.id === 'string'
        && 'payload' in sobre;
}

function recordar(id) {
    idsRecibidos.add(id);

    if (idsRecibidos.size > MAX_IDS_RECORDADOS) {
        idsRecibidos.delete(idsRecibidos.values().next().value);
    }
}

function despachar(sobre) {
    if (!esSobreValido(sobre) || idsRecibidos.has(sobre.id)) {
        return;
    }

    if (sobre.v !== VERSION_SOBRE) {
        console.warn(`[realtime] versión de sobre ${sobre.v} no soportada en "${sobre.type}"`);
        return;
    }

    recordar(sobre.id);
    avisar(sobre.type, sobre.payload, sobre);
}

function avisar(tipo, payload, sobre = null) {
    for (const fn of oyentes.get(tipo) ?? []) {
        try {
            fn(payload, sobre);
        } catch (error) {
            console.error(`[realtime] error en un oyente de "${tipo}"`, error);
        }
    }
}

function avisarTokenRenovado() {
    const token = sesion.token();
    const socketId = echo?.socketId();

    if (!token || !socketId || token === tokenAvisado) {
        return;
    }

    tokenAvisado = token;
    fetch('/api/broadcasting/user-auth', {
        method: 'POST',
        headers: { ...cabeceras(), 'Content-Type': 'application/json' },
        body: JSON.stringify({ socket_id: socketId }),
    }).catch(() => {
        tokenAvisado = null;
    });
}

window.addEventListener('parley:token-renovado', avisarTokenRenovado);

function suscribirPrivado(nombre) {
    if (!echo || canales.has(nombre)) {
        return canales.get(nombre) ?? null;
    }

    const canal = echo.private(nombre).listenToAll((_nombreEvento, sobre) => despachar(sobre));
    canales.set(nombre, canal);

    return canal;
}

function unirsePresencia() {
    echo.join('en-linea')
        .here((usuarios) => {
            enLinea.clear();
            usuarios.forEach((usuario) => enLinea.add(usuario.id));
            avisar('presencia.lista', { usuarioIds: [...enLinea] });
        })
        .joining((usuario) => {
            enLinea.add(usuario.id);
            avisar('presencia.conectado', { usuarioId: usuario.id });
        })
        .leaving((usuario) => {
            enLinea.delete(usuario.id);
            avisar('presencia.desconectado', { usuarioId: usuario.id, ultimaConexion: new Date().toISOString() });
        });
}

export const realtime = {
    conectar() {
        const usuario = sesion.usuario();

        if (echo || !sesion.token() || !usuario) {
            return;
        }

        const seguro = window.location.protocol === 'https:';

        echo = new Echo({
            broadcaster: 'reverb',
            Pusher,
            key: import.meta.env.VITE_REVERB_APP_KEY,
            wsHost: seguro
                ? (import.meta.env.VITE_REVERB_WSS_HOST || window.location.hostname)
                : import.meta.env.VITE_REVERB_HOST,
            wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
            wssPort: Number(window.location.port) || 443,
            forceTLS: seguro,
            enabledTransports: ['ws', 'wss'],
            channelAuthorization: {
                endpoint: '/api/broadcasting/auth',
                transport: 'ajax',
                headersProvider: cabeceras,
            },
            userAuthentication: {
                endpoint: '/api/broadcasting/user-auth',
                transport: 'ajax',
                headers: {},
                headersProvider: cabeceras,
            },
        });

        window.Echo = echo;

        dejarDeVigilar = vigilarReconexion(echo.connector.pusher, {
            alEsperar: (segundos) => bannerConexion.esperar(segundos),
            alIntentar: () => bannerConexion.intentando(),
            alReconectar: () => {
                bannerConexion.ocultar();
                avisar('conexion.restablecida', {});
            },
        });

        echo.connector.pusher.connection.bind('error', (error) => {
            const codigo = error?.data?.code;

            if (codigo) {
                avisar('conexion.error', { codigo, mensaje: error.data.message });
            }
        });

        echo.connector.signin();
        tokenAvisado = sesion.token();
        revisionToken = setInterval(avisarTokenRenovado, REVISAR_TOKEN_MS);
        suscribirPrivado(`usuario.${usuario.id}`);
        unirsePresencia();
    },

    estaEnLinea(usuarioId) {
        return enLinea.has(Number(usuarioId));
    },

    on(tipo, fn) {
        if (!oyentes.has(tipo)) {
            oyentes.set(tipo, new Set());
        }
        oyentes.get(tipo).add(fn);

        return () => oyentes.get(tipo)?.delete(fn);
    },

    escucharConversacion(conversacionId) {
        const nombre = `conversacion.${conversacionId}`;
        const nuevo = !canales.has(nombre);
        const canal = suscribirPrivado(nombre);

        if (canal && nuevo) {
            canal.listenForWhisper('escribiendo', (datos) => avisar('escribiendo.whisper', { ...datos, conversacionId }));
        }

        return canal;
    },

    emitir(tipo, payload) {
        avisar(tipo, payload);
    },

    susurrar(conversacionId, evento, datos) {
        canales.get(`conversacion.${conversacionId}`)?.whisper(evento, datos);
    },

    dejarConversacion(conversacionId) {
        const nombre = `conversacion.${conversacionId}`;

        if (echo && canales.has(nombre)) {
            echo.leave(nombre);
            canales.delete(nombre);
        }
    },

    socketId() {
        return echo?.socketId() ?? null;
    },

    desconectar() {
        dejarDeVigilar();
        clearInterval(revisionToken);
        tokenAvisado = null;
        bannerConexion.ocultar();
        echo?.disconnect();
        echo = null;
        window.Echo = undefined;
        canales.clear();
        idsRecibidos.clear();
        enLinea.clear();
    },
};

window.realtime = realtime;
