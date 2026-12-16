/*
| Cliente de la API (Dome). Lo usan todas las pantallas.
|
|   import { api } from './api';              // o window.api desde un <script> de Blade
|   const chats = await api.get('/conversaciones');
|   const chat = await api.post('/conversaciones', { usuarioId: 3 });
|
| Las rutas van SIN el prefijo /api. Agrega solo el token Bearer y la cabecera X-Socket-ID
| (la necesita toOthers() en el servidor).
|
| Si la respuesta no es 2xx lanza ErrorApi:
|   error.estado   código HTTP (0 si no hubo conexión)
|   error.message  texto para mostrar
|   error.codigo, error.timestamp, error.traceId   de la respuesta estándar
|   error.errores  errores por campo, por ejemplo { email: ['Escribe un correo válido.'] }
|
| Sesión: api.sesion.token(), api.sesion.usuario(), api.sesion.guardar({...}), api.sesion.borrar(),
| api.sesion.exigir() (al abrir una pantalla que pide sesión) y await api.sesion.cerrar().
|
| Renovación del token (RF-02). El token de acceso dura 15 min y api.js lo cambia solo:
|   - un minuto antes de que venza, para que el WebSocket no se cierre (RNF-04);
|   - ante un 401: renueva y repite la petición una vez.
| Si el token de refresco ya no sirve, borra la sesión y lleva a /login desde las pantallas que la piden.
| Eventos en window: "parley:token-renovado" (lo escucha realtime.js) y "parley:sesion-vencida".
*/

const CLAVES = {
    acceso: 'parley.tokenAcceso',
    refresco: 'parley.tokenRefresco',
    usuario: 'parley.usuario',
};
const PREFIJO_USUARIO_CODIFICADO = 'v1:';

// Se renueva un minuto antes de que venza; si falla (por ejemplo, sin red), se reintenta a los 30 s
const ANTICIPO_MS = 60 * 1000;
const REINTENTO_MS = 30 * 1000;

// Con esta llave, solo una pestaña a la vez renueva: el token de refresco cambia en cada uso
const LLAVE_RENOVACION = 'parley-renovar-token';

// Aquí un 401 significa otra cosa (clave incorrecta, token de refresco inválido) y renovar no lo arregla
const SIN_RENOVACION = new Set(['/auth/login', '/auth/registro', '/auth/refresh', '/auth/logout']);

// Pantallas que no piden sesión: ahí no se redirige al perderla
const PAGINAS_PUBLICAS = new Set(['/', '/login', '/registro', '/estilo']);

// Forma de lo que se guarda en el navegador: lo que no la cumple se descarta
const FORMATO_ACCESO = /^[\w-]+\.[\w-]+\.[\w-]+$/; // JWT: tres partes en base64url
const FORMATO_REFRESCO = /^[\w-]{32,256}$/; // texto aleatorio sin estructura

// Del usuario se guardan solo estos campos, cada uno con su forma (la misma que valida el servidor).
// Lo demás se descarta: el usuario también llega por la dirección al volver de Google.
const FORMATO_ID = /^[1-9]\d{0,17}$/;
const FORMATO_NOMBRE = /^[^\p{Cc}]{1,80}$/u; // hasta 80 caracteres, sin caracteres de control
const FORMATO_NOMBRE_USUARIO = /^[\w.]{1,30}$/;
const FORMATO_EMAIL = /^[^\s@]{1,64}@[^\s@]{1,190}$/;
const FORMATO_ROL = /^(USUARIO|ADMINISTRADOR)$/;
const FORMATO_COLOR = /^(limon|rosa|menta|cielo)$/;
const FORMATO_FOTO = /^(\/storage\/[\w./-]{1,200}|https:\/\/[\w.-]{1,100}\/[^\s"'<>]{0,500})$/;
const FORMATO_ESTADO = /^[^\p{Cc}]{0,140}$/u;

let temporizador = null;
let renovando = null;

export class ErrorApi extends Error {
    constructor({ estado, mensaje, codigo = null, timestamp = null, traceId = null, errores = {} }) {
        super(mensaje);
        this.name = 'ErrorApi';
        this.estado = estado;
        this.codigo = codigo;
        this.timestamp = timestamp;
        this.traceId = traceId;
        this.errores = errores;
    }
}

export const sesion = {
    token: () => localStorage.getItem(CLAVES.acceso),
    tokenRefresco: () => localStorage.getItem(CLAVES.refresco),
    usuario: () => leerUsuario(),

    /**
     * Guarda lo que venga: tras el login, los tres; al renovar, los tokens y el usuario.
     * Cada dato se guarda solo si tiene la forma esperada; lo demás se descarta.
     */
    guardar({ tokenAcceso, tokenRefresco, usuario }) {
        if (cumple(FORMATO_ACCESO, tokenAcceso)) almacenar(CLAVES.acceso, tokenAcceso);
        if (cumple(FORMATO_REFRESCO, tokenRefresco)) almacenar(CLAVES.refresco, tokenRefresco);
        const limpio = usuarioGuardable(usuario);
        if (limpio) almacenar(CLAVES.usuario, PREFIJO_USUARIO_CODIFICADO + encodeURIComponent(JSON.stringify(limpio)));

        if (tokenAcceso) programarRenovacion();
    },

    borrar() {
        clearTimeout(temporizador);
        Object.values(CLAVES).forEach((clave) => localStorage.removeItem(clave));
    },

    /** Para las pantallas que piden sesión: sin ella lleva a /login. Devuelve true si hay sesión. */
    exigir() {
        if (sesion.token() && sesion.usuario()) return true;

        location.assign('/login');
        return false;
    },

    /** Revoca el token de refresco en el servidor y borra la sesión de este navegador. */
    async cerrar() {
        const refresco = sesion.tokenRefresco();

        if (refresco) {
            // Si no hay conexión, igual se cierra aquí; el token del servidor vence solo
            await publicar('/auth/logout', { tokenRefresco: refresco }).catch(() => {});
        }

        sesion.borrar();
        window.realtime?.desconectar();
    },
};

function cumple(formato, valor) {
    return typeof valor === 'string' && formato.test(valor);
}

/**
 * Copia del usuario con solo los campos que usa la app, cada uno con su forma; el que no la cumple
 * queda en null. Sin un id y un nombre válidos devuelve null y no se guarda nada.
 */
function usuarioGuardable(usuario) {
    const id = String(usuario?.id ?? '');
    if (!cumple(FORMATO_ID, id) || !cumple(FORMATO_NOMBRE, usuario.nombre)) return null;

    return {
        id: Number(id),
        nombre: usuario.nombre,
        nombreUsuario: siCumple(FORMATO_NOMBRE_USUARIO, usuario.nombreUsuario),
        email: siCumple(FORMATO_EMAIL, usuario.email),
        rol: siCumple(FORMATO_ROL, usuario.rol) ?? 'USUARIO',
        colorAvatar: siCumple(FORMATO_COLOR, usuario.colorAvatar),
        fotoUrl: siCumple(FORMATO_FOTO, usuario.fotoUrl),
        mensajeEstado: siCumple(FORMATO_ESTADO, usuario.mensajeEstado),
    };
}

function leerUsuario() {
    const almacenado = localStorage.getItem(CLAVES.usuario);
    if (!almacenado) return null;

    try {
        const contenido = almacenado.startsWith(PREFIJO_USUARIO_CODIFICADO)
            ? decodeURIComponent(almacenado.slice(PREFIJO_USUARIO_CODIFICADO.length))
            : almacenado;
        const usuario = JSON.parse(contenido);
        return usuarioGuardable(usuario);
    } catch {
        return null;
    }
}

function siCumple(formato, valor) {
    return cumple(formato, valor) ? valor : null;
}

/** Único lugar donde se escribe en el almacenamiento. */
function almacenar(clave, valor) {
    localStorage.setItem(clave, valor);
}

function avisar(nombre) {
    window.dispatchEvent(new CustomEvent(nombre));
}

function irAlLogin() {
    const ruta = location.pathname;

    if (!PAGINAS_PUBLICAS.has(ruta) && !ruta.startsWith('/auth/')) {
        location.assign('/login?aviso=vencida');
    }
}

function publicar(ruta, cuerpo) {
    return fetch(`/api${ruta}`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(cuerpo),
    });
}

// ---- Renovación del token -------------------------------------------------------------------

/** Cuándo vence el token (ms), leído de su carga. Solo sirve para programar: el servidor es quien lo valida. */
function vencimiento(token) {
    try {
        const carga = token.split('.')[1].replaceAll('-', '+').replaceAll('_', '/');

        return JSON.parse(atob(carga)).exp * 1000;
    } catch {
        return null;
    }
}

function programarRenovacion() {
    clearTimeout(temporizador);

    const token = sesion.token();
    const vence = token && sesion.tokenRefresco() ? vencimiento(token) : null;

    if (!vence) return;

    temporizador = setTimeout(async () => {
        if (await renovar(token)) {
            programarRenovacion();
        } else if (sesion.token()) {
            // Sin red o con el servidor caído: la sesión se conserva y se vuelve a intentar
            temporizador = setTimeout(programarRenovacion, REINTENTO_MS);
        }
    }, Math.max(vence - ANTICIPO_MS - Date.now(), 0));
}

/** `tokenUsado` es el token de acceso con el que falló la petición, o el que está por vencer. */
function renovar(tokenUsado) {
    renovando ??= conLlave(() => renovarSesion(tokenUsado)).finally(() => {
        renovando = null;
    });

    return renovando;
}

function conLlave(tarea) {
    return navigator.locks ? navigator.locks.request(LLAVE_RENOVACION, tarea) : tarea();
}

/** Devuelve true si después de esto hay un token de acceso nuevo. */
async function renovarSesion(tokenUsado) {
    // Otra pestaña pudo renovar mientras esta esperaba la llave
    if (sesion.token() !== tokenUsado) return Boolean(sesion.token());

    const refresco = sesion.tokenRefresco();
    if (!refresco) return false;

    let respuesta;
    try {
        respuesta = await publicar('/auth/refresh', { tokenRefresco: refresco });
    } catch {
        return false;
    }

    if (respuesta.ok) {
        const datos = await respuesta.json().catch(() => null);
        if (!datos?.tokenAcceso) return false;

        sesion.guardar(datos);
        avisar('parley:token-renovado');

        return true;
    }

    // 401: el token de refresco venció, ya se usó o se revocó. 403: suspendieron la cuenta.
    if (respuesta.status === 401 || respuesta.status === 403) {
        sesion.borrar();
        avisar('parley:sesion-vencida');
        irAlLogin();
    }

    return false;
}

// Otra pestaña renovó el token o cerró la sesión: esta se entera por el almacenamiento compartido
window.addEventListener('storage', (evento) => {
    if (evento.key !== CLAVES.acceso) return;

    if (evento.newValue === null) {
        clearTimeout(temporizador);
        window.realtime?.desconectar();
        irAlLogin();
    } else {
        programarRenovacion();
        avisar('parley:token-renovado');
    }
});

// Las pestañas ocultas retrasan los temporizadores: al volver se revisa de inmediato
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) programarRenovacion();
});

// ---- Peticiones -----------------------------------------------------------------------------

async function enviar(metodo, ruta, cuerpo) {
    const cabeceras = { Accept: 'application/json' };

    const token = sesion.token();
    if (token) cabeceras.Authorization = `Bearer ${token}`;

    const socketId = window.Echo?.socketId?.();
    if (socketId) cabeceras['X-Socket-ID'] = socketId;

    let body;
    if (cuerpo instanceof FormData) {
        body = cuerpo; // para subir archivos: el navegador pone el Content-Type
    } else if (cuerpo !== undefined) {
        cabeceras['Content-Type'] = 'application/json';
        body = JSON.stringify(cuerpo);
    }

    let respuesta;
    try {
        respuesta = await fetch(`/api${ruta}`, { method: metodo, headers: cabeceras, body });
    } catch {
        throw new ErrorApi({ estado: 0, codigo: 'SIN_CONEXION', mensaje: 'No hay conexión con el servidor.' });
    }

    // Un 204 o un error que no venga en JSON quedan como null
    const datos = await respuesta.json().catch(() => null);

    return { respuesta, datos, token };
}

async function pedir(metodo, ruta, cuerpo) {
    let resultado = await enviar(metodo, ruta, cuerpo);

    // El token venció (o lo revocaron): se renueva y se repite la petición una sola vez
    if (resultado.respuesta.status === 401 && resultado.token && !SIN_RENOVACION.has(ruta) && (await renovar(resultado.token))) {
        resultado = await enviar(metodo, ruta, cuerpo);
    }

    const { respuesta, datos } = resultado;

    if (!respuesta.ok) {
        throw new ErrorApi({
            estado: respuesta.status,
            mensaje: datos?.mensaje ?? datos?.message ?? 'Ocurrió un error. Intenta otra vez.',
            codigo: datos?.codigo,
            timestamp: datos?.timestamp,
            traceId: datos?.traceId,
            errores: datos?.errores ?? datos?.errors,
        });
    }

    return datos;
}

export const api = {
    get: (ruta) => pedir('GET', ruta),
    post: (ruta, cuerpo) => pedir('POST', ruta, cuerpo),
    put: (ruta, cuerpo) => pedir('PUT', ruta, cuerpo),
    delete: (ruta, cuerpo) => pedir('DELETE', ruta, cuerpo),
    sesion,
};

window.api = api;

// Si ya hay sesión al abrir la pantalla, deja programada la renovación
programarRenovacion();
