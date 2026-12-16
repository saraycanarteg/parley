// Cliente de tiempo real (Jeancarlo). Envuelve a Echo para que el resto de la app
// no hable con Reverb directamente: solo se conecta una vez y escucha por tipo.
//
//   realtime.conectar();                // después del login; usa la sesión de api.js
//   const dejar = realtime.on('mensaje.nuevo', (payload, sobre) => { ... });
//   realtime.escucharConversacion(7);   // eventos de private-conversacion.7
//   dejar();                            // deja de escuchar
//   realtime.on('conexion.restablecida', () => { ... });  // tras una caída (para sincronizar)
//   realtime.on('presencia.conectado', ({ usuarioId }) => { ... });  // también presencia.desconectado
//   realtime.estaEnLinea(5);                                         // true / false
//
// Todos los eventos llegan con el sobre de EventoTiempoReal: {v, type, id, timestamp, payload}.

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { sesion } from './api';
import { bannerConexion } from './banner-conexion';
import { vigilarReconexion } from './reconexion';

const VERSION_SOBRE = 1;
const MAX_IDS_RECORDADOS = 500;
const REVISAR_TOKEN_MS = 30 * 1000;

const oyentes = new Map(); // tipo -> Set de funciones
const idsRecibidos = new Set(); // para descartar el mismo evento si llega dos veces
const canales = new Map(); // nombre -> canal de Echo
const enLinea = new Set(); // ids de los usuarios en presence-en-linea

let echo = null;
let dejarDeVigilar = () => {};
let revisionToken = null;
let tokenAvisado = null;

function cabeceras() {
    const token = sesion.token();

    // Se lee en cada petición: el JWT dura 15 min y se renueva sin reconectar.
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

// El servidor cierra el socket si el JWT con el que se identificó vence (RNF-04).
// Cuando api.js renueva el token, se vuelve a identificar para que anote el nuevo vencimiento.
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
        tokenAvisado = null; // se reintenta en la próxima revisión
    });
}

// api.js avisa en cuanto renueva el token (o lo hace otra pestaña), sin esperar a la revisión periódica
window.addEventListener('parley:token-renovado', avisarTokenRenovado);

function suscribirPrivado(nombre) {
    if (!echo || canales.has(nombre)) {
        return canales.get(nombre) ?? null;
    }

    // listenToAll recibe cualquier evento del canal; el tipo sale del propio sobre.
    const canal = echo.private(nombre).listenToAll((_nombreEvento, sobre) => despachar(sobre));
    canales.set(nombre, canal);

    return canal;
}

// Canal de presencia: Reverb avisa quién está (here), quién entra (joining) y quién sale (leaving).
// Un usuario con varias pestañas cuenta una sola vez; sale cuando cierra la última.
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
    /**
     * Abre la conexión con Reverb, identifica al usuario y se suscribe a su canal personal.
     * Llamarla después del login: el token y el usuario salen de api.sesion.
     */
    conectar() {
        const usuario = sesion.usuario();

        if (echo || !sesion.token() || !usuario) {
            return;
        }

        // Por https (Caddy) el socket va por wss al mismo host y puerto, en /app.
        // Por http (desarrollo en :8000) va directo a Reverb en :8080.
        const seguro = window.location.protocol === 'https:';

        echo = new Echo({
            broadcaster: 'reverb',
            Pusher,
            key: import.meta.env.VITE_REVERB_APP_KEY,
            wsHost: seguro ? window.location.hostname : import.meta.env.VITE_REVERB_HOST,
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
                // Echo escribe aquí X-CSRF-TOKEN al hallar la meta csrf-token; sin el objeto lanza TypeError
                headers: {},
                headersProvider: cabeceras,
            },
        });

        // api.js lee window.Echo.socketId() para enviar X-Socket-ID (toOthers)
        window.Echo = echo;

        dejarDeVigilar = vigilarReconexion(echo.connector.pusher, {
            alEsperar: (segundos) => bannerConexion.esperar(segundos),
            alIntentar: () => bannerConexion.intentando(),
            alReconectar: () => {
                bannerConexion.ocultar();
                avisar('conexion.restablecida', {});
            },
        });

        // Errores del protocolo, por ejemplo 4301 al pasar el límite de mensajes por segundo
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

    /** Si el usuario está conectado ahora (según el canal de presencia). */
    estaEnLinea(usuarioId) {
        return enLinea.has(Number(usuarioId));
    },

    /** Escucha un tipo de evento ("mensaje.nuevo"). Devuelve una función para dejar de escuchar. */
    on(tipo, fn) {
        if (!oyentes.has(tipo)) {
            oyentes.set(tipo, new Set());
        }
        oyentes.get(tipo).add(fn);

        return () => oyentes.get(tipo)?.delete(fn);
    },

    /** Se suscribe a los eventos de una conversación (private-conversacion.{id}). */
    escucharConversacion(conversacionId) {
        const nombre = `conversacion.${conversacionId}`;
        const nuevo = !canales.has(nombre);
        const canal = suscribirPrivado(nombre);

        // Los whispers no pasan por Laravel: van de navegador a navegador por Reverb
        if (canal && nuevo) {
            canal.listenForWhisper('escribiendo', (datos) => avisar('escribiendo.whisper', { ...datos, conversacionId }));
        }

        return canal;
    },

    /** Avisa a los oyentes de esta pestaña sin pasar por el servidor (por ejemplo, mensajes.sincronizados). */
    emitir(tipo, payload) {
        avisar(tipo, payload);
    },

    /** Envía un whisper (evento client-*) a los demás que tienen abierta la conversación. */
    susurrar(conversacionId, evento, datos) {
        canales.get(`conversacion.${conversacionId}`)?.whisper(evento, datos);
    },

    /** Deja de recibir los eventos de una conversación. */
    dejarConversacion(conversacionId) {
        const nombre = `conversacion.${conversacionId}`;

        if (echo && canales.has(nombre)) {
            echo.leave(nombre);
            canales.delete(nombre);
        }
    },

    /** Id del socket, para enviarlo en X-Socket-ID y que toOthers() no devuelva el evento al emisor. */
    socketId() {
        return echo?.socketId() ?? null;
    },

    /** Cierra la conexión (por ejemplo, al cerrar sesión). */
    desconectar() {
        // Primero se deja de vigilar: esta desconexión es a propósito y no se reintenta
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
