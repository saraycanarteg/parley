// Panel de información del grupo (Danny): resources/views/conversaciones/info-grupo.blade.php.
//
// Cuando se abre un grupo (evento 'chat.abierto' de chat.js), pone un botón en el encabezado del chat.
// El panel muestra los miembros (GET /conversaciones/{id}); el creador agrega personas
// (POST /grupos/{id}/participantes) y las retira (DELETE), y cualquiera puede salir (POST /grupos/{id}/salir).
//
// Con conversacion.actualizada del grupo abierto se vuelve a pedir: si a esta persona la retiraron
// (o salió desde otro dispositivo), se avisa y se vuelve a la lista.

import { api, sesion } from './api';
import { avisos } from './avisos';
import { crearAvatar } from './avatar';
import { realtime } from './realtime';

const MINIMO_BUSQUEDA = 2;
const ESPERA_BUSQUEDA_MS = 300;
const SIN_ACCESO = new Set([403, 404]);

const modal = document.querySelector('[data-info-grupo]');
const pantalla = document.getElementById('pantalla-chats');

let abierta = null; // id de la conversación abierta en el chat
let grupo = null; // datos del grupo abierto, como llegan de GET /conversaciones/{id}
let espera = null;
let busqueda = 0;
const encontrados = new Map(); // id -> persona de la última búsqueda

const yo = () => sesion.usuario()?.id;
const esCreador = () => grupo?.creadorId === yo();

function el(selector) {
    return modal.querySelector(selector);
}

function mostrarError(texto) {
    const error = el('[data-info-error]');
    error.hidden = !texto;
    error.querySelector('[data-texto]').textContent = texto ?? '';
}

function chip(texto, color) {
    const span = document.createElement('span');
    span.className = `inline-flex shrink-0 items-center rounded-full ${color} px-3 py-1 text-etiqueta font-medium`;
    span.textContent = texto;

    return span;
}

function filaPersona(persona, accion = null) {
    const fila = document.createElement('li');
    fila.className = 'flex items-center gap-3 rounded-campo px-2 py-2';

    const textos = document.createElement('span');
    textos.className = 'min-w-0 flex-1';

    const nombre = document.createElement('span');
    nombre.className = 'block truncate font-medium';
    nombre.textContent = persona.id === yo() ? `${persona.nombre} (tú)` : persona.nombre;

    const usuario = document.createElement('span');
    usuario.className = 'block truncate text-pequeno text-gris';
    usuario.textContent = `@${persona.nombreUsuario}`;

    textos.append(nombre, usuario);
    fila.append(crearAvatar(persona, { tamano: 'sm', usuarioId: persona.id }), textos);

    if (persona.esCreador) fila.append(chip('Creador', 'bg-limon'));
    if (accion) fila.append(accion);

    return fila;
}

function botonRetirar(persona) {
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.dataset.retirar = persona.id;
    boton.className = 'grid size-9 shrink-0 place-items-center rounded-[0.625rem] text-tinta transition hover:bg-crema';
    boton.setAttribute('aria-label', `Retirar a ${persona.nombre}`);
    boton.title = `Retirar a ${persona.nombre}`;
    boton.textContent = '×';

    return boton;
}

function botonAgregar(persona) {
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.dataset.agregar = persona.id;
    boton.className = 'shrink-0 rounded-full border border-tinta px-3 py-1 text-etiqueta font-medium transition hover:bg-crema';
    boton.textContent = 'Agregar';
    boton.setAttribute('aria-label', `Agregar a ${persona.nombre}`);

    return boton;
}

function pintar() {
    el('[data-info-nombre]').textContent = grupo.nombre;
    el('[data-info-cuenta]').textContent = `${grupo.participantes.length} ${grupo.participantes.length === 1 ? 'miembro' : 'miembros'}`;

    el('[data-info-miembros]').replaceChildren(...grupo.participantes.map((p) => filaPersona(
        p,
        esCreador() && p.id !== yo() ? botonRetirar(p) : null,
    )));

    el('[data-solo-creador]').hidden = !esCreador();
}

async function cargar(id) {
    grupo = await api.get(`/conversaciones/${id}`);

    return grupo;
}

// ---- Botón del encabezado -------------------------------------------------------------------

function quitarBoton() {
    pantalla.querySelector('[data-abrir-info-grupo]')?.remove();
}

function ponerBoton() {
    if (pantalla.querySelector('[data-abrir-info-grupo]')) return;

    const boton = document.getElementById('plantilla-boton-info-grupo').content.firstElementChild.cloneNode(true);
    pantalla.querySelector('[data-chat] header').append(boton);
}

async function alAbrirChat({ conversacionId }) {
    abierta = conversacionId;
    grupo = null;
    quitarBoton();

    try {
        const datos = await cargar(conversacionId);
        if (abierta === conversacionId && datos.tipo === 'GRUPO') ponerBoton();
    } catch {
        // El chat ya avisa si no se pudo abrir; sin datos simplemente no hay botón
    }
}

// ---- Acciones -------------------------------------------------------------------------------

/** Ya no está en el grupo: se avisa y se vuelve a la lista (el chat abierto deja de servir). */
function salirDeLaPantalla(texto) {
    const conversacionId = abierta;

    // Primero se suelta el grupo: así el aviso de abajo no vuelve a entrar en el oyente de este archivo
    abierta = null;
    grupo = null;
    quitarBoton();

    if (modal.open) modal.close();
    avisos.mostrar(texto, { etiqueta: 'Grupo' });
    realtime.emitir('conversacion.actualizada', { conversacionId, motivo: 'participante_salio', usuarioIds: [yo()] });
    setTimeout(() => location.assign('/chats'), 1200);
}

async function accion(promesa) {
    mostrarError(null);

    try {
        grupo = await promesa;
        pintar();
    } catch (error) {
        mostrarError(error.message);
    }
}

async function buscarParaAgregar() {
    const campo = el('[name="agregar-personas"]');
    const estado = el('[data-info-estado]');
    const resultados = el('[data-info-resultados]');
    const texto = campo.value.trim();
    const actual = ++busqueda;

    if ([...texto].length < MINIMO_BUSQUEDA) {
        estado.textContent = '';
        resultados.replaceChildren();
        return;
    }

    estado.textContent = 'Buscando…';

    try {
        const miembros = new Set(grupo.participantes.map((p) => p.id));
        const personas = (await api.get(`/usuarios?q=${encodeURIComponent(texto)}`)).filter((p) => !miembros.has(p.id));
        if (actual !== busqueda) return;

        encontrados.clear();
        personas.forEach((p) => encontrados.set(p.id, p));
        estado.textContent = personas.length === 0 ? 'No hay nadie más para agregar con ese texto.' : '';
        resultados.replaceChildren(...personas.map((p) => filaPersona(p, botonAgregar(p))));
    } catch (error) {
        if (actual !== busqueda) return;

        estado.textContent = '';
        mostrarError(error.errores?.q?.[0] ?? error.message);
    }
}

function limpiarBusqueda() {
    busqueda++;
    clearTimeout(espera);
    el('[name="agregar-personas"]').value = '';
    el('[data-info-estado]').textContent = '';
    el('[data-info-resultados]').replaceChildren();
}

// ---- Arranque -------------------------------------------------------------------------------

if (modal && pantalla && sesion.token()) {
    realtime.on('chat.abierto', alAbrirChat);

    pantalla.addEventListener('click', async (evento) => {
        if (!evento.target.closest('[data-abrir-info-grupo]') || abierta === null) return;

        mostrarError(null);
        limpiarBusqueda();

        try {
            await cargar(abierta);
            pintar();
            modal.showModal();
        } catch (error) {
            avisos.desdeError(error);
        }
    });

    el('[data-info-miembros]').addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-retirar]');
        if (!boton) return;

        const persona = grupo.participantes.find((p) => p.id === Number(boton.dataset.retirar));
        if (!persona || !window.confirm(`¿Retirar a ${persona.nombre} del grupo?`)) return;

        void accion(api.delete(`/grupos/${grupo.id}/participantes`, { usuarioId: persona.id }));
    });

    el('[data-info-resultados]').addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-agregar]');
        if (!boton) return;

        boton.disabled = true;
        void accion(api.post(`/grupos/${grupo.id}/participantes`, { usuarioIds: [Number(boton.dataset.agregar)] }))
            .then(limpiarBusqueda);
    });

    el('[name="agregar-personas"]').addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscarParaAgregar, ESPERA_BUSQUEDA_MS);
    });

    el('[name="agregar-personas"]').addEventListener('keydown', (evento) => {
        if (evento.key !== 'Enter') return;

        evento.preventDefault();
        clearTimeout(espera);
        void buscarParaAgregar(); // atrapa sus propios errores
    });

    el('[data-salir-grupo]').addEventListener('click', async () => {
        if (!grupo || !window.confirm(`¿Salir del grupo "${grupo.nombre}"?`)) return;

        try {
            await api.post(`/grupos/${grupo.id}/salir`);
            salirDeLaPantalla(`Saliste de "${grupo.nombre}".`);
        } catch (error) {
            mostrarError(error.message);
        }
    });

    // Cambios del grupo abierto hechos por otros (o por esta misma persona en otro dispositivo)
    realtime.on('conversacion.actualizada', async ({ conversacionId, usuarioIds = [] }) => {
        if (conversacionId !== abierta || !grupo) return;

        try {
            await cargar(conversacionId);
            if (modal.open) pintar();
        } catch (error) {
            if (SIN_ACCESO.has(error.estado) || usuarioIds.includes(yo())) {
                salirDeLaPantalla(`Ya no estás en "${grupo?.nombre ?? 'el grupo'}".`);
            }
        }
    });
}
