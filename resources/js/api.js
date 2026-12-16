const CLAVES = {
    acceso: 'parley.tokenAcceso',
    refresco: 'parley.tokenRefresco',
    usuario: 'parley.usuario',
};
const PREFIJO_USUARIO_CODIFICADO = 'v1:';

const ANTICIPO_MS = 60 * 1000;
const REINTENTO_MS = 30 * 1000;

const LLAVE_RENOVACION = 'parley-renovar-token';

const SIN_RENOVACION = new Set(['/auth/login', '/auth/registro', '/auth/refresh', '/auth/logout']);

const PAGINAS_PUBLICAS = new Set(['/', '/login', '/registro', '/estilo']);

const FORMATO_ACCESO = /^[\w-]+\.[\w-]+\.[\w-]+$/;
const FORMATO_REFRESCO = /^[\w-]{32,256}$/;

const FORMATO_ID = /^[1-9]\d{0,17}$/;
const FORMATO_NOMBRE = /^[^\p{Cc}]{1,80}$/u;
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

    exigir() {
        if (sesion.token() && sesion.usuario()) return true;

        location.assign('/login');
        return false;
    },

    async cerrar() {
        const refresco = sesion.tokenRefresco();

        if (refresco) {
            await publicar('/auth/logout', { tokenRefresco: refresco }).catch(() => {});
        }

        sesion.borrar();
        window.realtime?.desconectar();
    },
};

function cumple(formato, valor) {
    return typeof valor === 'string' && formato.test(valor);
}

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
            temporizador = setTimeout(programarRenovacion, REINTENTO_MS);
        }
    }, Math.max(vence - ANTICIPO_MS - Date.now(), 0));
}

function renovar(tokenUsado) {
    renovando ??= conLlave(() => renovarSesion(tokenUsado)).finally(() => {
        renovando = null;
    });

    return renovando;
}

function conLlave(tarea) {
    return navigator.locks ? navigator.locks.request(LLAVE_RENOVACION, tarea) : tarea();
}

async function renovarSesion(tokenUsado) {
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

    if (respuesta.status === 401 || respuesta.status === 403) {
        sesion.borrar();
        avisar('parley:sesion-vencida');
        irAlLogin();
    }

    return false;
}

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

document.addEventListener('visibilitychange', () => {
    if (!document.hidden) programarRenovacion();
});

async function enviar(metodo, ruta, cuerpo) {
    const cabeceras = { Accept: 'application/json' };

    const token = sesion.token();
    if (token) cabeceras.Authorization = `Bearer ${token}`;

    const socketId = window.Echo?.socketId?.();
    if (socketId) cabeceras['X-Socket-ID'] = socketId;

    let body;
    if (cuerpo instanceof FormData) {
        body = cuerpo;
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

    const datos = await respuesta.json().catch(() => null);

    return { respuesta, datos, token };
}

async function pedir(metodo, ruta, cuerpo) {
    let resultado = await enviar(metodo, ruta, cuerpo);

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

programarRenovacion();
