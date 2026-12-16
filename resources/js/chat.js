import { api, sesion } from './api';
import { avisos } from './avisos';
import { crearAvatar } from './avatar';
import { escribiendo } from './escribiendo';
import { estados } from './estados';
import { realtime } from './realtime';
import { ticks } from './ticks';

const MAXIMO_CARACTERES = 2000;
const AVISAR_DESDE = 1800;
const CERCA_DEL_FINAL_PX = 120;

const formatoHora = new Intl.DateTimeFormat('es', { hour: '2-digit', minute: '2-digit' });
const formatoDia = new Intl.DateTimeFormat('es', { weekday: 'long', day: 'numeric', month: 'long' });
const formatoDiaConAnio = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'long', year: 'numeric' });
const formatoNumero = new Intl.NumberFormat('es');

const pantalla = document.getElementById('pantalla-chats');

let abierta = null;
let porSeq = new Map();
let porClientId = new Map();
let participantes = new Map();
let hayMas = false;
let cargandoAnteriores = null;
let cargaInicial = Promise.resolve();

const yo = () => sesion.usuario()?.id;
const escritorio = () => window.matchMedia('(min-width: 768px)').matches;

function uuid() {
    if (crypto.randomUUID) return crypto.randomUUID();

    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');

    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

function ultimoSeq() {
    return porSeq.size === 0 ? 0 : Math.max(...porSeq.keys());
}

const zona = pantalla?.querySelector('[data-chat]');
const lista = zona?.querySelector('[data-mensajes]');
const desplazable = zona?.querySelector('[data-chat-desplazable]');

function crearBurbuja({ emisorId, contenido, creadoEn = null }) {
    const propio = emisorId === yo();

    const fila = document.createElement('li');
    fila.dataset.mensaje = '';
    fila.dataset.emisor = emisorId;
    fila.className = `flex ${propio ? 'justify-end' : 'justify-start'}`;

    const burbuja = document.createElement('div');
    burbuja.dataset.burbuja = '';
    burbuja.className = propio
        ? 'max-w-[85%] rounded-burbuja rounded-br-[6px] border border-cielo bg-cielo/30 px-4 py-2 text-[#001d32] sm:max-w-[70%]'
        : 'max-w-[85%] rounded-burbuja rounded-bl-[6px] border border-borde bg-papel px-4 py-2 sm:max-w-[70%]';

    if (!propio) {
        const autor = document.createElement('p');
        autor.dataset.autor = '';
        autor.hidden = true;
        autor.className = 'text-etiqueta font-medium text-gris';
        burbuja.append(autor);
    }

    const texto = document.createElement('p');
    texto.dataset.texto = '';
    texto.className = 'text-cuerpo break-words whitespace-pre-wrap';
    texto.textContent = contenido;

    const pie = document.createElement('p');
    pie.dataset.pie = '';
    pie.className = 'mt-0.5 flex items-center justify-end gap-1.5 text-etiqueta font-normal text-tinta';

    const hora = document.createElement('time');
    pie.append(hora);

    burbuja.append(texto, pie);
    fila.append(burbuja);

    if (creadoEn) ponerHora(fila, creadoEn);

    return fila;
}

function ponerHora(fila, creadoEn) {
    const hora = fila.querySelector('time');
    hora.dateTime = creadoEn;
    hora.textContent = formatoHora.format(new Date(creadoEn));
    fila.dataset.creadoEn = creadoEn;
}

function marcarEnvio(fila, estado, mensaje = null) {
    const burbuja = fila.querySelector('[data-burbuja]');
    const pie = fila.querySelector('[data-pie]');
    pie.querySelectorAll('[data-envio], [data-ticks]').forEach((el) => el.remove());

    fila.dataset.envio = estado;
    burbuja.classList.toggle('bg-cielo/30', estado !== 'fallido');
    burbuja.classList.toggle('border-cielo', estado !== 'fallido');
    burbuja.classList.toggle('bg-rosa', estado === 'fallido');

    if (estado === 'enviando') {
        const aviso = document.createElement('span');
        aviso.dataset.envio = '';
        aviso.textContent = 'Enviando…';
        pie.append(aviso);
    } else if (estado === 'fallido') {
        const reintentar = document.createElement('button');
        reintentar.type = 'button';
        reintentar.dataset.envio = '';
        reintentar.dataset.reintentar = '';
        reintentar.className = 'font-medium underline underline-offset-2';
        reintentar.textContent = 'No enviado · Reintentar';
        pie.append(reintentar);
    } else if (mensaje) {
        const plantilla = document.getElementById('plantilla-ticks').content.firstElementChild.cloneNode(true);
        plantilla.dataset.conversacion = mensaje.conversacionId;
        plantilla.dataset.seq = mensaje.seq;
        pie.append(plantilla);
        ticks.repintar(fila);
    }
}

function colocar(fila) {
    const seq = Number(fila.dataset.seq);
    const siguiente = [...lista.querySelectorAll('[data-mensaje]')]
        .find((otra) => otra !== fila && (!otra.dataset.seq || Number(otra.dataset.seq) > seq));

    lista.insertBefore(fila, siguiente ?? null);
}

function nombreDelDia(fecha) {
    const hoy = new Date();
    const ayer = new Date(hoy);
    ayer.setDate(hoy.getDate() - 1);

    if (fecha.toDateString() === hoy.toDateString()) return 'Hoy';
    if (fecha.toDateString() === ayer.toDateString()) return 'Ayer';

    const texto = fecha.getFullYear() === hoy.getFullYear() ? formatoDia.format(fecha) : formatoDiaConAnio.format(fecha);

    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

function crearSeparador(fecha) {
    const separador = document.createElement('li');
    separador.dataset.separador = '';
    separador.className = 'my-3 flex justify-center';

    const chip = document.createElement('span');
    chip.className = 'rounded-full border border-borde bg-papel px-3.5 py-1 text-etiqueta font-medium';
    chip.textContent = nombreDelDia(fecha);
    separador.append(chip);

    return separador;
}

function organizar() {
    lista.querySelectorAll('[data-separador]').forEach((el) => el.remove());

    let diaAnterior = null;
    let emisorAnterior = null;

    lista.querySelectorAll('[data-mensaje]').forEach((fila) => {
        const fecha = fila.dataset.creadoEn ? new Date(fila.dataset.creadoEn) : new Date();
        const dia = fecha.toDateString();

        if (dia !== diaAnterior) {
            fila.before(crearSeparador(fecha));
            diaAnterior = dia;
            emisorAnterior = null;
        }

        const autor = fila.querySelector('[data-autor]');
        if (autor) {
            const nombre = participantes.get(Number(fila.dataset.emisor))?.nombre;
            autor.textContent = nombre ?? '';
            autor.hidden = abierta?.tipo !== 'GRUPO' || !nombre || fila.dataset.emisor === emisorAnterior;
        }

        emisorAnterior = fila.dataset.emisor;
    });
}

function cercaDelFinal() {
    return desplazable.scrollHeight - desplazable.scrollTop - desplazable.clientHeight < CERCA_DEL_FINAL_PX;
}

function bajarAlFinal() {
    desplazable.scrollTop = desplazable.scrollHeight;
}

function mostrar(mensaje) {
    if (mensaje.conversacionId !== abierta?.id || porSeq.has(mensaje.seq)) return;

    const clave = `${mensaje.emisorId}:${mensaje.clientMessageId}`;
    const fila = porClientId.get(clave) ?? crearBurbuja(mensaje);

    fila.dataset.seq = mensaje.seq;
    fila.dataset.id = mensaje.id;
    ponerHora(fila, mensaje.creadoEn);
    if (mensaje.emisorId === yo()) marcarEnvio(fila, 'confirmado', mensaje);

    porSeq.set(mensaje.seq, fila);
    porClientId.set(clave, fila);
    colocar(fila);
}

function mostrarVarios(mensajes) {
    const estabaAbajo = cercaDelFinal();
    mensajes.forEach(mostrar);
    organizar();
    if (estabaAbajo) bajarAlFinal();
    marcarVistos();
}

function chatALaVista() {
    return document.visibilityState === 'visible' && (pantalla.dataset.vista === 'chat' || escritorio());
}

function marcarVistos() {
    const seq = ultimoSeq();
    if (!abierta || seq === 0) return;

    if (chatALaVista()) {
        estados.marcarLeido(abierta.id, seq);
    } else {
        estados.marcarEntregado(abierta.id, seq);
    }
}

async function enviar(fila, conversacionId, clientMessageId, contenido) {
    marcarEnvio(fila, 'enviando');

    try {
        const ack = await api.post(`/conversaciones/${conversacionId}/mensajes`, { clientMessageId, contenido });

        realtime.emitir('mensaje.enviado', ack);
        if (abierta?.id === conversacionId) mostrar(ack);
    } catch (error) {
        if (fila.isConnected) marcarEnvio(fila, 'fallido');
        avisos.desdeError(error);
    }
}

function enviarNuevo(contenido) {
    const clientMessageId = uuid();
    const fila = crearBurbuja({ emisorId: yo(), contenido });
    fila.dataset.clientId = clientMessageId;

    porClientId.set(`${yo()}:${clientMessageId}`, fila);
    lista.append(fila);
    organizar();
    bajarAlFinal();

    void enviar(fila, abierta.id, clientMessageId, contenido);
}

const compositor = zona?.querySelector('[data-compositor]');
const campo = compositor?.elements.contenido;
const contador = compositor?.querySelector('[data-contador]');

function ajustarCampo() {
    campo.style.height = 'auto';
    campo.style.height = `${campo.scrollHeight}px`;

    const largo = [...campo.value].length;
    contador.hidden = largo < AVISAR_DESDE;
    contador.textContent = `${formatoNumero.format(largo)} / ${formatoNumero.format(MAXIMO_CARACTERES)}`;
}

function alEnviarCompositor(evento) {
    evento.preventDefault();

    const contenido = campo.value.trim();
    if (!abierta || contenido === '') return;

    if ([...contenido].length > MAXIMO_CARACTERES) {
        avisos.mostrar('El mensaje es demasiado largo: máximo 2 000 caracteres.', { etiqueta: 'Muy largo' });
        return;
    }

    escribiendo.parar(abierta.id);
    campo.value = '';
    ajustarCampo();
    enviarNuevo(contenido);
}

const anteriores = pantalla?.querySelector('[data-anteriores]');

function usarParticipantes(conversacion, datos) {
    participantes = new Map(datos.map((p) => [p.usuarioId, p]));
    ticks.usarCursores(conversacion.id, datos);

    if (conversacion.tipo === 'GRUPO') {
        const nombres = datos.map((p) => (p.usuarioId === yo() ? 'Tú' : p.nombre));
        zona.querySelector('[data-chat-detalle]').textContent = nombres.join(', ');
    }
}

function mostrarBotonAnteriores() {
    anteriores.hidden = !hayMas;
}

async function cargarHistorial(conversacion) {
    lista.setAttribute('aria-busy', 'true');

    try {
        const pagina = await api.get(`/conversaciones/${conversacion.id}/mensajes`);
        if (abierta?.id !== conversacion.id) return;

        usarParticipantes(conversacion, pagina.participantes);
        hayMas = pagina.hayMas;
        pagina.mensajes.forEach(mostrar);
        organizar();
        bajarAlFinal();
        marcarVistos();
    } catch (error) {
        if (abierta?.id === conversacion.id) avisos.desdeError(error);
    } finally {
        lista.removeAttribute('aria-busy');
        mostrarBotonAnteriores();
    }
}

function cargarAnteriores() {
    if (!abierta || !hayMas || cargandoAnteriores) return cargandoAnteriores;

    const conversacion = abierta;
    const antesDeSeq = Math.min(...porSeq.keys());

    cargandoAnteriores = api.get(`/conversaciones/${conversacion.id}/mensajes?antesDeSeq=${antesDeSeq}`)
        .then((pagina) => {
            if (abierta?.id !== conversacion.id) return;

            const desdeAbajo = desplazable.scrollHeight - desplazable.scrollTop;
            hayMas = pagina.hayMas;
            pagina.mensajes.forEach(mostrar);
            organizar();
            desplazable.scrollTop = desplazable.scrollHeight - desdeAbajo;
        })
        .catch((error) => avisos.desdeError(error))
        .finally(() => {
            cargandoAnteriores = null;
            mostrarBotonAnteriores();
        });

    return cargandoAnteriores;
}

function pintarEncabezado(conversacion) {
    const otro = conversacion.otroUsuario;
    const avatar = otro
        ? crearAvatar(otro, { usuarioId: otro.id })
        : crearAvatar({ nombre: conversacion.nombre, colorAvatar: 'cielo' });

    zona.querySelector('[data-chat-avatar]').replaceChildren(avatar);
    zona.querySelector('[data-chat-nombre]').textContent = conversacion.nombre;

    const detalle = zona.querySelector('[data-chat-detalle]');
    detalle.replaceChildren();

    if (otro) {
        const presencia = document.createElement('span');
        presencia.dataset.ultimaConexionDe = otro.id;
        detalle.append(presencia);
    } else {
        detalle.textContent = 'Grupo';
    }

    const aviso = zona.querySelector('[data-chat-escribiendo]');
    aviso.dataset.escribiendoEn = conversacion.id;
    aviso.hidden = true;
}

function abrir(conversacion) {
    pantalla.dataset.vista = 'chat';

    if (abierta?.id === conversacion.id) {
        marcarVistos();
        return cargaInicial;
    }

    if (abierta) {
        escribiendo.parar(abierta.id);
        realtime.dejarConversacion(abierta.id);
    }

    abierta = conversacion;
    porSeq = new Map();
    porClientId = new Map();
    participantes = new Map();
    hayMas = false;
    lista.replaceChildren();
    anteriores.hidden = true;

    pantalla.querySelector('[data-chat-vacio]').hidden = true;
    zona.hidden = false;
    pintarEncabezado(conversacion);

    realtime.escucharConversacion(conversacion.id);
    realtime.emitir('chat.abierto', { conversacionId: conversacion.id });

    cargaInicial = cargarHistorial(conversacion);

    if (escritorio()) campo.focus();

    return cargaInicial;
}

const MAXIMO_PAGINAS_HACIA_ATRAS = 20;

async function cargarHasta(seq, paginasRestantes) {
    if (porSeq.has(seq) || !hayMas || paginasRestantes === 0) return;

    await cargarAnteriores();
    await cargarHasta(seq, paginasRestantes - 1);
}

async function irA(seq) {
    await cargaInicial;
    await cargarHasta(seq, MAXIMO_PAGINAS_HACIA_ATRAS);

    const burbuja = porSeq.get(seq)?.querySelector('[data-burbuja]');
    if (!burbuja) return;

    burbuja.scrollIntoView({ block: 'center', behavior: 'smooth' });
    burbuja.classList.add('ring-2', 'ring-tinta', 'ring-offset-2');
    setTimeout(() => burbuja.classList.remove('ring-2', 'ring-tinta', 'ring-offset-2'), 2000);
}

export const chat = {
    abrir,
    abierta: () => abierta?.id ?? null,
    aLaVista: chatALaVista,
    irA,
    ultimoSeq,
};

window.chat = chat;

if (pantalla && api.sesion.exigir()) {
    realtime.conectar();

    compositor.addEventListener('submit', alEnviarCompositor);

    campo.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && !evento.shiftKey && !evento.isComposing) {
            evento.preventDefault();
            compositor.requestSubmit();
        }
    });

    campo.addEventListener('input', () => {
        ajustarCampo();
        if (!abierta) return;

        if (campo.value.trim() === '') {
            escribiendo.parar(abierta.id);
        } else {
            escribiendo.avisar(abierta.id);
        }
    });

    anteriores.querySelector('button').addEventListener('click', cargarAnteriores);

    new IntersectionObserver((entradas) => {
        if (entradas.some((e) => e.isIntersecting)) cargarAnteriores();
    }, { root: desplazable, rootMargin: '200px 0px 0px 0px' }).observe(anteriores);

    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-reintentar]');
        if (!boton || !abierta) return;

        const fila = boton.closest('[data-mensaje]');
        void enviar(fila, abierta.id, fila.dataset.clientId, fila.querySelector('[data-texto]').textContent);
    });

    pantalla.querySelector('[data-volver]').addEventListener('click', () => {
        pantalla.dataset.vista = 'lista';
    });

    pantalla.querySelector('[data-cerrar-sesion]').addEventListener('click', async (evento) => {
        evento.currentTarget.disabled = true;
        await api.sesion.cerrar();
        location.assign('/login');
    });

    realtime.on('mensaje.nuevo', (mensaje) => {
        if (mensaje.conversacionId === abierta?.id) {
            mostrarVarios([mensaje]);
        } else if (mensaje.emisorId !== yo()) {
            estados.marcarEntregado(mensaje.conversacionId, mensaje.seq);
        }
    });

    realtime.on('mensajes.sincronizados', ({ mensajes }) => {
        mostrarVarios(mensajes.filter((m) => m.conversacionId === abierta?.id));
    });

    document.addEventListener('visibilitychange', marcarVistos);
}
