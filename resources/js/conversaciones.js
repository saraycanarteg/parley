// Nuevo chat y nuevo grupo (Danny): modal de resources/views/conversaciones/nueva.blade.php.
//
// - Chat: se busca a una persona con el buscador de Dome (GET /usuarios?q=) y al elegirla se pide
//   POST /conversaciones. Si el chat ya existía, la API devuelve el mismo (200) y se abre igual.
// - Grupo: nombre y 2 personas o más, cada una como un chip cielo con su ×. POST /grupos.
//
// En los dos casos se abre el chat. Si la lista ya lo tenía (un chat que ya existía), se abre con
// listaChats.abrir(), que pone en 0 sus no leídos igual que un clic en la lista. Si es nuevo, se abre
// con chat.abrir() (la respuesta trae lo mismo que la lista) y se avisa a esta pestaña con
// 'conversacion.actualizada' para que lista-chats.js recargue la lista.
// Las demás pestañas y personas reciben ese mismo evento desde el servidor.

import { api } from './api';
import { crearAvatar } from './avatar';
import { chat } from './chat';
import { listaChats } from './lista-chats';
import { realtime } from './realtime';

const MINIMO_BUSQUEDA = 2;
const ESPERA_BUSQUEDA_MS = 300;
const MINIMO_OTROS_EN_GRUPO = 2;

const modal = document.querySelector('[data-nueva-conversacion]');

let modo = 'chat';
let espera = null;
let busqueda = 0; // para descartar respuestas de búsquedas viejas
let enviando = false;
let intento = 0; // sube al cerrar el modal: una respuesta que llega después ya no abre nada
const seleccionados = new Map(); // id -> persona

function crearFilaPersona(persona) {
    const fila = document.createElement('li');
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.dataset.persona = persona.id;
    boton.className = 'flex w-full items-center gap-3 rounded-campo px-2 py-2 text-left transition hover:bg-crema aria-pressed:bg-cielo/40';

    if (modo === 'grupo') boton.setAttribute('aria-pressed', String(seleccionados.has(persona.id)));

    const textos = document.createElement('span');
    textos.className = 'min-w-0 flex-1';

    const nombre = document.createElement('span');
    nombre.className = 'block truncate font-medium';
    nombre.textContent = persona.nombre;

    const usuario = document.createElement('span');
    usuario.className = 'block truncate text-pequeno text-gris';
    usuario.textContent = `@${persona.nombreUsuario}`;

    textos.append(nombre, usuario);
    boton.append(crearAvatar(persona, { tamano: 'sm', usuarioId: persona.id }), textos);
    fila.append(boton);

    return fila;
}

/** Chip cielo con ×, igual que <x-chip color="cielo" quitar="…">. componentes.js lo quita al tocar la ×. */
function crearChip(persona) {
    const chip = document.createElement('span');
    chip.dataset.seleccionado = persona.id;
    chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-cielo py-1.5 pr-1.5 pl-3.5 text-etiqueta font-medium tracking-[0.02em] whitespace-nowrap';
    chip.append(document.createTextNode(persona.nombre));

    const quitar = document.createElement('button');
    quitar.type = 'button';
    quitar.dataset.quitarChip = '';
    quitar.className = 'grid size-5 place-items-center rounded-full transition hover:bg-tinta/10';
    quitar.setAttribute('aria-label', `Quitar a ${persona.nombre}`);
    quitar.textContent = '×';
    chip.append(quitar);

    return chip;
}

function elementos() {
    return {
        nombreGrupo: modal.querySelector('[name="nombre-grupo"]'),
        campo: modal.querySelector('[name="buscar-personas"]'),
        estado: modal.querySelector('[data-estado-busqueda]'),
        resultados: modal.querySelector('[data-resultados-personas]'),
        chips: modal.querySelector('[data-seleccionados]'),
        sinSeleccionados: modal.querySelector('[data-sin-seleccionados]'),
        cuenta: modal.querySelector('[data-cuenta-seleccionados]'),
        crearGrupo: modal.querySelector('[data-crear-grupo]'),
        error: modal.querySelector('[data-error-conversacion]'),
    };
}

function mostrarError(texto) {
    const { error } = elementos();
    error.hidden = !texto;
    error.querySelector('[data-texto]').textContent = texto ?? '';
}

function actualizarGrupo() {
    const { chips, sinSeleccionados, cuenta, crearGrupo, nombreGrupo } = elementos();

    chips.querySelectorAll('[data-seleccionado]').forEach((chip) => chip.remove());
    seleccionados.forEach((persona) => chips.append(crearChip(persona)));

    sinSeleccionados.hidden = seleccionados.size > 0;
    cuenta.textContent = `(${seleccionados.size})`;
    crearGrupo.disabled = enviando || seleccionados.size < MINIMO_OTROS_EN_GRUPO || nombreGrupo.value.trim() === '';

    modal.querySelectorAll('[data-persona]').forEach((boton) => {
        boton.setAttribute('aria-pressed', String(seleccionados.has(Number(boton.dataset.persona))));
    });
}

function cambiarModo(nuevo) {
    modo = nuevo;
    modal.querySelectorAll('[data-modo]').forEach((boton) => boton.setAttribute('aria-pressed', String(boton.dataset.modo === modo)));
    modal.querySelectorAll('[data-solo-grupo]').forEach((zona) => { zona.hidden = modo !== 'grupo'; });

    const { crearGrupo, resultados } = elementos();
    crearGrupo.hidden = modo !== 'grupo';
    resultados.querySelectorAll('[data-persona]').forEach((boton) => {
        if (modo === 'grupo') boton.setAttribute('aria-pressed', String(seleccionados.has(Number(boton.dataset.persona))));
        else boton.removeAttribute('aria-pressed');
    });

    mostrarError(null);
    actualizarGrupo();
}

const porId = new Map(); // personas de la última búsqueda

async function buscar() {
    const { campo, estado, resultados } = elementos();
    const texto = campo.value.trim();
    const actual = ++busqueda;

    if ([...texto].length < MINIMO_BUSQUEDA) {
        estado.textContent = `Escribe al menos ${MINIMO_BUSQUEDA} caracteres para buscar.`;
        resultados.replaceChildren();
        return;
    }

    estado.textContent = 'Buscando…';
    mostrarError(null);

    try {
        const personas = await api.get(`/usuarios?q=${encodeURIComponent(texto)}`);
        if (actual !== busqueda) return;

        personas.forEach((p) => porId.set(p.id, p));
        estado.textContent = personas.length === 0 ? `No encontramos a nadie con "${texto}".` : '';
        resultados.replaceChildren(...personas.map(crearFilaPersona));
    } catch (error) {
        if (actual !== busqueda) return;

        estado.textContent = '';
        mostrarError(error.errores?.q?.[0] ?? error.message);
    }
}

/** Abre la conversación recién creada (o la que ya existía) y avisa a la lista. */
async function abrirCreada(conversacion) {
    modal.close();

    // Ya estaba en la lista: se abre como con un clic, así sus no leídos quedan en 0
    await listaChats.abrir(conversacion.id);
    if (chat.abierta() === conversacion.id) return;

    realtime.emitir('conversacion.actualizada', { conversacionId: conversacion.id, motivo: 'creada', usuarioIds: [] });
    history.replaceState(null, '', `#c=${conversacion.id}`);
    await chat.abrir(conversacion);
}

async function crear(ruta, cuerpo) {
    if (enviando) return;

    enviando = true;
    const actual = intento;
    mostrarError(null);
    actualizarGrupo();

    try {
        const conversacion = await api.post(ruta, cuerpo);
        if (actual === intento) await abrirCreada(conversacion); // chat.js atrapa sus propios errores
    } catch (error) {
        if (actual !== intento) return;

        const primero = Object.values(error.errores ?? {})[0]?.[0];
        mostrarError(primero ?? error.message);
    } finally {
        enviando = false;
        actualizarGrupo();
    }
}

function reiniciar() {
    const { campo, nombreGrupo, resultados, estado } = elementos();

    busqueda++;
    intento++;
    clearTimeout(espera);
    campo.value = '';
    nombreGrupo.value = '';
    resultados.replaceChildren();
    estado.textContent = `Escribe al menos ${MINIMO_BUSQUEDA} caracteres para buscar.`;
    seleccionados.clear();
    porId.clear();
    cambiarModo('chat');
}

if (modal) {
    const { campo, nombreGrupo, resultados, chips, crearGrupo } = elementos();

    modal.querySelectorAll('[data-modo]').forEach((boton) => {
        boton.addEventListener('click', () => cambiarModo(boton.dataset.modo));
    });

    campo.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscar, ESPERA_BUSQUEDA_MS);
    });

    // Enter busca de inmediato y no envía nada
    campo.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Enter') return;

        evento.preventDefault();
        clearTimeout(espera);
        void buscar(); // buscar() atrapa sus propios errores
    });

    nombreGrupo.addEventListener('input', actualizarGrupo);

    resultados.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-persona]');
        if (!boton) return;

        const persona = porId.get(Number(boton.dataset.persona));
        if (!persona) return;

        if (modo === 'chat') {
            void crear('/conversaciones', { usuarioId: persona.id });
            return;
        }

        if (seleccionados.has(persona.id)) seleccionados.delete(persona.id);
        else seleccionados.set(persona.id, persona);
        actualizarGrupo();
    });

    // La × del chip: componentes.js lo quita del DOM y avisa con chip:quitado
    chips.addEventListener('chip:quitado', (evento) => {
        seleccionados.delete(Number(evento.target.dataset.seleccionado));
        queueMicrotask(actualizarGrupo);
    });

    crearGrupo.addEventListener('click', () => {
        void crear('/grupos', { nombre: nombreGrupo.value.trim(), participantes: [...seleccionados.keys()] });
    });

    modal.addEventListener('close', reiniciar);

    // Al abrir, el foco va al buscador
    document.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-abrir-modal="nueva-conversacion"]')) campo.focus();
    });
}
