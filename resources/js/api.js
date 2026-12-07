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
| Sesión: api.sesion.token(), api.sesion.usuario(), api.sesion.guardar({...}) y api.sesion.borrar().
*/

const CLAVES = {
    acceso: 'parley.tokenAcceso',
    refresco: 'parley.tokenRefresco',
    usuario: 'parley.usuario',
};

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
    usuario: () => JSON.parse(localStorage.getItem(CLAVES.usuario) ?? 'null'),

    /** Guarda lo que venga: tras el login, los tres; al renovar, solo los tokens. */
    guardar({ tokenAcceso, tokenRefresco, usuario }) {
        if (tokenAcceso) localStorage.setItem(CLAVES.acceso, tokenAcceso);
        if (tokenRefresco) localStorage.setItem(CLAVES.refresco, tokenRefresco);
        if (usuario) localStorage.setItem(CLAVES.usuario, JSON.stringify(usuario));
    },

    borrar() {
        Object.values(CLAVES).forEach((clave) => localStorage.removeItem(clave));
    },
};

async function pedir(metodo, ruta, cuerpo) {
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
