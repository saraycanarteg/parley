import { api, sesion } from './api';
import { crearAvatar } from './avatar';
import { chat } from './chat';
import { realtime } from './realtime';
import { sincronizacion } from './sincronizacion';

const pantalla = document.getElementById('pantalla-chats');
const lista = pantalla?.querySelector('[data-lista-chats]');
const estado = pantalla?.querySelector('[data-lista-estado]');

const conversaciones = new Map();
let recarga = null;

const formatoHora = new Intl.DateTimeFormat('es', { hour: '2-digit', minute: '2-digit' });
const formatoFecha = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short' });

const yo = () => sesion.usuario()?.id;

function cuando(iso) {
    if (!iso) return '';

    const fecha = new Date(iso);
    const hoy = new Date();
    const ayer = new Date(hoy);
    ayer.setDate(hoy.getDate() - 1);

    if (fecha.toDateString() === hoy.toDateString()) return formatoHora.format(fecha);
    if (fecha.toDateString() === ayer.toDateString()) return 'ayer';

    return formatoFecha.format(fecha);
}

function actividad(conversacion) {
    return new Date(conversacion.ultimoMensaje?.creadoEn ?? conversacion.creadaEn).getTime();
}

function vistaPrevia(conversacion) {
    const ultimo = conversacion.ultimoMensaje;
    if (!ultimo) return 'Todavía no hay mensajes';

    if (ultimo.emisorId === yo()) return `Tú: ${ultimo.contenido}`;
    if (conversacion.tipo === 'GRUPO' && ultimo.emisorNombre) return `${ultimo.emisorNombre}: ${ultimo.contenido}`;

    return ultimo.contenido;
}

function crearFila(conversacion) {
    const otro = conversacion.otroUsuario;

    const fila = document.createElement('li');
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.dataset.abrirChat = conversacion.id;
    boton.className = 'flex w-full items-center gap-3 rounded-campo border border-transparent px-3 py-3 text-left transition hover:bg-papel aria-[current=true]:border-cielo aria-[current=true]:bg-[#e7f2ff]';
    if (chat.abierta() === conversacion.id) boton.setAttribute('aria-current', 'true');

    const avatar = otro
        ? crearAvatar(otro, { usuarioId: otro.id })
        : crearAvatar({ nombre: conversacion.nombre, colorAvatar: 'cielo' });

    const cuerpo = document.createElement('span');
    cuerpo.className = 'min-w-0 flex-1';

    const arriba = document.createElement('span');
    arriba.className = 'flex items-baseline justify-between gap-2';

    const nombre = document.createElement('span');
    nombre.className = 'truncate font-medium';
    nombre.textContent = conversacion.nombre;

    const hora = document.createElement('span');
    hora.className = 'shrink-0 text-pequeno text-gris';
    hora.textContent = cuando(conversacion.ultimoMensaje?.creadoEn);

    arriba.append(nombre, hora);

    const abajo = document.createElement('span');
    abajo.className = 'flex items-center justify-between gap-2';

    const previa = document.createElement('span');
    previa.className = 'truncate text-pequeno text-gris';
    previa.textContent = vistaPrevia(conversacion);
    abajo.append(previa);

    if (conversacion.noLeidos > 0) {
        const contador = document.createElement('span');
        contador.className = 'grid h-5 min-w-5 shrink-0 place-items-center rounded-full bg-rosa px-1.5 text-etiqueta font-medium text-tinta';
        contador.textContent = conversacion.noLeidos > 99 ? '99+' : conversacion.noLeidos;
        contador.setAttribute('aria-label', `${conversacion.noLeidos} sin leer`);
        abajo.append(contador);
    }

    cuerpo.append(arriba, abajo);
    boton.append(avatar, cuerpo);
    fila.append(boton);

    return fila;
}

function pintar() {
    const ordenadas = [...conversaciones.values()].sort((a, b) => actividad(b) - actividad(a) || b.id - a.id);

    lista.replaceChildren(...ordenadas.map(crearFila));

    estado.hidden = ordenadas.length > 0;
    estado.textContent = 'Aún no tienes conversaciones.';
}

async function cargar() {
    try {
        const { conversaciones: datos } = await api.get('/conversaciones');

        conversaciones.clear();
        datos.forEach((c) => conversaciones.set(c.id, c));
        pintar();
    } catch {
        estado.hidden = false;
        estado.textContent = 'No se pudo cargar la lista. Revisa tu conexión.';
    }
}

function recargar() {
    clearTimeout(recarga);
    recarga = setTimeout(cargar, 300);
}

function registrar(mensaje) {
    const conversacion = conversaciones.get(mensaje.conversacionId);

    if (!conversacion) {
        recargar();
        return;
    }

    if (mensaje.seq <= (conversacion.ultimoMensaje?.seq ?? 0)) return;

    conversacion.ultimoSeq = Math.max(conversacion.ultimoSeq, mensaje.seq);
    conversacion.ultimoMensaje = { ...mensaje, emisorNombre: null };

    if (mensaje.emisorId !== yo() && !(chat.abierta() === conversacion.id && chat.aLaVista())) {
        conversacion.noLeidos += 1;
    }

    pintar();
}

function abrir(id) {
    const conversacion = conversaciones.get(id);
    if (!conversacion) return Promise.resolve();

    conversacion.noLeidos = 0;
    const carga = chat.abrir(conversacion);
    history.replaceState(null, '', `#c=${id}`);
    pintar();

    return carga;
}

export const listaChats = { abrir };

if (pantalla && sesion.token()) {
    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-abrir-chat]');
        if (boton) void abrir(Number(boton.dataset.abrirChat));
    });

    realtime.on('mensaje.nuevo', registrar);
    realtime.on('mensaje.enviado', registrar);
    realtime.on('mensajes.sincronizados', ({ mensajes }) => mensajes.forEach(registrar));

    realtime.on('mensaje.estado', ({ conversacionId, usuarioId, leidoHastaSeq }) => {
        const conversacion = conversaciones.get(conversacionId);

        if (usuarioId === yo() && conversacion && leidoHastaSeq >= conversacion.ultimoSeq && conversacion.noLeidos > 0) {
            conversacion.noLeidos = 0;
            pintar();
        }
    });

    realtime.on('conversacion.actualizada', recargar);

    realtime.on('conexion.restablecida', recargar);

    sincronizacion.usarCursores(() => {
        const cursores = Object.fromEntries([...conversaciones.values()].map((c) => [c.id, c.ultimoSeq]));
        const abierta = chat.abierta();
        if (abierta) cursores[abierta] = Math.max(cursores[abierta] ?? 0, chat.ultimoSeq());

        return cursores;
    });

    void iniciar();
}

async function iniciar() {
    await cargar();

    const desdeDireccion = Number(new URLSearchParams(location.hash.slice(1)).get('c'));
    if (desdeDireccion) await abrir(desdeDireccion);
}
