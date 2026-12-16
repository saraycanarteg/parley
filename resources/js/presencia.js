import { api, sesion } from './api';
import { realtime } from './realtime';

const MAXIMO_POR_CONSULTA = 100;
const UN_MINUTO = 60 * 1000;

const estados = new Map();
const porConsultar = new Set();
let consultaProgramada = null;

export function textoUltimaConexion(enLinea, ultimaConexion, ahora = Date.now()) {
    if (enLinea) {
        return 'en línea';
    }

    if (!ultimaConexion) {
        return '';
    }

    const minutos = Math.floor((ahora - new Date(ultimaConexion).getTime()) / UN_MINUTO);

    if (minutos < 1) {
        return 'últ. vez hace un momento';
    }

    if (minutos < 60) {
        return `últ. vez hace ${minutos} min`;
    }

    const horas = Math.floor(minutos / 60);

    if (horas < 24) {
        return `últ. vez hace ${horas} h`;
    }

    const dias = Math.floor(horas / 24);

    return `últ. vez hace ${dias} ${dias === 1 ? 'día' : 'días'}`;
}

function pintar(usuarioId) {
    const estado = estados.get(usuarioId);

    if (!estado) {
        return;
    }

    document.querySelectorAll(`[data-presencia-de="${usuarioId}"]`).forEach((avatar) => {
        const punto = avatar.querySelector('[data-presencia]');

        if (punto) {
            punto.classList.toggle('bg-menta', estado.enLinea);
            punto.classList.toggle('bg-borde', !estado.enLinea);
        }

        const etiqueta = (avatar.getAttribute('aria-label') ?? '').replace(/, (en línea|desconectado)$/, '');
        avatar.setAttribute('aria-label', `${etiqueta}${estado.enLinea ? ', en línea' : ', desconectado'}`);
    });

    document.querySelectorAll(`[data-ultima-conexion-de="${usuarioId}"]`).forEach((texto) => {
        if (estado.ultimaConexion) {
            texto.dataset.ultimaConexion = estado.ultimaConexion;
        }

        texto.textContent = textoUltimaConexion(estado.enLinea, estado.ultimaConexion);
    });
}

function actualizar(usuarioId, cambios) {
    const id = Number(usuarioId);
    estados.set(id, { enLinea: false, ultimaConexion: null, ...estados.get(id), ...cambios });
    pintar(id);
}

async function consultarPendientes() {
    consultaProgramada = null;
    const ids = [...porConsultar].slice(0, MAXIMO_POR_CONSULTA);
    ids.forEach((id) => porConsultar.delete(id));

    if (ids.length === 0) {
        return;
    }

    try {
        const lista = await api.get(`/presencia?ids=${ids.join(',')}`);

        lista.forEach(({ usuarioId, enLinea, ultimaConexion }) => {
            actualizar(usuarioId, { enLinea: enLinea || realtime.estaEnLinea(usuarioId), ultimaConexion });
        });
    } catch {
    }

    if (porConsultar.size > 0) {
        consultaProgramada = setTimeout(consultarPendientes, 0);
    }
}

function idsEn(raiz) {
    const ids = new Set();
    const elementos = [raiz, ...raiz.querySelectorAll('[data-presencia-de], [data-ultima-conexion-de]')];

    elementos.forEach((el) => {
        const id = el.dataset?.presenciaDe ?? el.dataset?.ultimaConexionDe;

        if (id) {
            ids.add(Number(id));
        }
    });

    return ids;
}

export function hidratar(raiz = document.body) {
    if (!sesion.token()) {
        return;
    }

    idsEn(raiz).forEach((id) => {
        if (estados.has(id)) {
            pintar(id);
        } else {
            porConsultar.add(id);
        }
    });

    if (porConsultar.size > 0 && !consultaProgramada) {
        consultaProgramada = setTimeout(consultarPendientes, 50);
    }
}

realtime.on('presencia.lista', ({ usuarioIds }) => {
    const conectados = new Set(usuarioIds);
    estados.forEach((_estado, id) => actualizar(id, { enLinea: conectados.has(id) }));
    usuarioIds.forEach((id) => actualizar(id, { enLinea: true }));
});

realtime.on('presencia.conectado', ({ usuarioId }) => actualizar(usuarioId, { enLinea: true }));

realtime.on('presencia.desconectado', ({ usuarioId, ultimaConexion }) => {
    actualizar(usuarioId, { enLinea: false, ultimaConexion });
});

setInterval(() => {
    document.querySelectorAll('[data-ultima-conexion-de]').forEach((texto) => {
        const estado = estados.get(Number(texto.dataset.ultimaConexionDe));
        texto.textContent = textoUltimaConexion(estado?.enLinea ?? false, estado?.ultimaConexion ?? texto.dataset.ultimaConexion);
    });
}, UN_MINUTO);

new MutationObserver((cambios) => {
    cambios.forEach(({ addedNodes }) => {
        addedNodes.forEach((nodo) => {
            if (nodo instanceof HTMLElement) {
                hidratar(nodo);
            }
        });
    });
}).observe(document.body, { childList: true, subtree: true });

hidratar();

window.presencia = { hidratar, textoUltimaConexion };
