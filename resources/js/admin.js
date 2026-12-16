// Administración (Danny): resources/views/admin.blade.php.
//
// - Usuarios (GET /admin/usuarios): un interruptor por cuenta. Apagarlo suspende la cuenta
//   (POST /admin/usuarios/{id}/suspender) y encenderlo la reactiva. Los administradores no se suspenden.
// - Bitácora (GET /admin/eventos): filtros por nivel, tipo, fechas y usuario, paginada de a 10.
//   Cada evento lleva un punto de color: menta para info, limón para advertencia y rosa para error.
//
// Además, en la lista de chats agrega el enlace a esta pantalla si el usuario es administrador.

import { api, sesion } from './api';
import { avisos } from './avisos';
import { crearAvatar } from './avatar';

const ADMINISTRADOR = 'ADMINISTRADOR';
const ESPERA_BUSQUEDA_MS = 300;

const PUNTO = { INFO: 'bg-menta', ADVERTENCIA: 'bg-limon', ERROR: 'bg-rosa' };
const NIVEL = { INFO: 'Información', ADVERTENCIA: 'Advertencia', ERROR: 'Error' };

const formatoFecha = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' });

const esAdministrador = () => sesion.usuario()?.rol === ADMINISTRADOR;

// ---- Enlace en la lista de chats ------------------------------------------------------------

const plantillaEnlace = document.getElementById('plantilla-enlace-admin');

if (plantillaEnlace && esAdministrador()) {
    const nav = document.querySelector('#pantalla-chats nav[aria-label="Cuenta"]');
    nav?.prepend(plantillaEnlace.content.firstElementChild.cloneNode(true));
}

// ---- Usuarios -------------------------------------------------------------------------------

const pantalla = document.getElementById('pantalla-admin');

let paginaUsuarios = 1;
let ultimaPaginaUsuarios = 1;
let consultaUsuarios = 0;

function chipRol(texto, color) {
    const chip = document.createElement('span');
    chip.className = `inline-flex shrink-0 items-center rounded-full ${color} px-3 py-1 text-etiqueta font-medium`;
    chip.textContent = texto;

    return chip;
}

function interruptor(usuario) {
    const etiqueta = document.getElementById('plantilla-interruptor').content.firstElementChild.cloneNode(true);
    const entrada = etiqueta.querySelector('input');
    const id = `activa-${usuario.id}`;

    etiqueta.htmlFor = id;
    entrada.id = id;
    entrada.dataset.usuario = usuario.id;
    entrada.checked = usuario.suspendidoEn === null;
    entrada.disabled = usuario.rol === ADMINISTRADOR;
    etiqueta.querySelector('span:last-child').textContent = entrada.checked
        ? `Cuenta de ${usuario.nombre} activa`
        : `Cuenta de ${usuario.nombre} suspendida`;

    return etiqueta;
}

function filaUsuario(usuario) {
    const fila = document.createElement('li');
    fila.dataset.filaUsuario = usuario.id;
    fila.className = 'flex items-center gap-3 px-2 py-2.5';

    const textos = document.createElement('div');
    textos.className = 'min-w-0 flex-1';

    const nombre = document.createElement('p');
    nombre.className = 'flex items-center gap-2 text-pequeno font-medium';
    const texto = document.createElement('span');
    texto.className = 'truncate';
    texto.textContent = usuario.nombre;
    nombre.append(texto);
    if (usuario.rol === ADMINISTRADOR) nombre.append(chipRol('Admin', 'bg-cielo'));
    if (usuario.suspendidoEn) nombre.append(chipRol('Suspendida', 'bg-rosa'));

    const detalle = document.createElement('p');
    detalle.className = 'truncate text-xs text-gris';
    detalle.textContent = `@${usuario.nombreUsuario} · ${usuario.email}`;

    textos.append(nombre, detalle);
    fila.append(crearAvatar(usuario, { tamano: 'sm', usuarioId: usuario.id }), textos, interruptor(usuario));

    return fila;
}

async function cargarUsuarios() {
    const estado = pantalla.querySelector('[data-usuarios-estado]');
    const lista = pantalla.querySelector('[data-usuarios]');
    const texto = pantalla.querySelector('[data-buscar-usuarios] [name="q"]').value.trim();
    const actual = ++consultaUsuarios;

    const consulta = new URLSearchParams({ pagina: paginaUsuarios });
    if (texto) consulta.set('q', texto);

    try {
        const datos = await api.get(`/admin/usuarios?${consulta}`);
        if (actual !== consultaUsuarios) return;

        ultimaPaginaUsuarios = datos.ultimaPagina;
        lista.replaceChildren(...datos.usuarios.map(filaUsuario));
        estado.hidden = datos.usuarios.length > 0;
        estado.textContent = 'No hay usuarios con ese texto.';

        const paginas = pantalla.querySelector('[data-usuarios-paginas]');
        paginas.hidden = datos.ultimaPagina <= 1;
        paginas.querySelector('[data-usuarios-pagina]').textContent = `Página ${datos.pagina} de ${datos.ultimaPagina}`;
        paginas.querySelector('[data-pagina-anterior]').disabled = datos.pagina <= 1;
        paginas.querySelector('[data-pagina-siguiente]').disabled = datos.pagina >= datos.ultimaPagina;
    } catch (error) {
        if (actual !== consultaUsuarios) return;

        estado.hidden = false;
        estado.textContent = error.message;
    }
}

async function cambiarCuenta(entrada) {
    const id = Number(entrada.dataset.usuario);
    const activar = entrada.checked;
    const nombre = entrada.closest('li').querySelector('p span').textContent;

    if (!activar && !window.confirm(`¿Suspender la cuenta de ${nombre}? Se cerrarán sus sesiones al instante.`)) {
        entrada.checked = true;
        return;
    }

    entrada.disabled = true;

    try {
        const usuario = await api.post(`/admin/usuarios/${id}/${activar ? 'reactivar' : 'suspender'}`);
        entrada.closest('li').replaceWith(filaUsuario(usuario));
        avisos.mostrar(activar ? `Se reactivó la cuenta de ${nombre}.` : `Se suspendió la cuenta de ${nombre}.`, { etiqueta: 'Listo' });
        await cargarEventos(true); // la suspensión ya está en la bitácora
    } catch (error) {
        entrada.checked = !activar;
        entrada.disabled = false;
        avisos.desdeError(error);
    }
}

// ---- Bitácora -------------------------------------------------------------------------------

let paginaEventos = 1;
let ultimaPaginaEventos = 1;
let consultaEventos = 0;

function filaEvento(evento) {
    const fila = document.createElement('li');
    fila.className = 'flex gap-3 py-2.5';

    const punto = document.createElement('span');
    punto.className = `mt-2 size-2.5 shrink-0 rounded-full ${PUNTO[evento.nivel] ?? 'bg-borde'}`;
    punto.setAttribute('role', 'img');
    punto.setAttribute('aria-label', NIVEL[evento.nivel] ?? evento.nivel);

    const cuerpo = document.createElement('div');
    cuerpo.className = 'min-w-0 flex-1';

    const arriba = document.createElement('p');
    arriba.className = 'flex flex-wrap items-baseline justify-between gap-x-3';

    const tipo = document.createElement('span');
    tipo.className = 'etiqueta';
    tipo.textContent = evento.tipo;

    const hora = document.createElement('time');
    hora.className = 'text-xs text-gris';
    hora.dateTime = evento.creadoEn;
    hora.textContent = formatoFecha.format(new Date(evento.creadoEn));

    arriba.append(tipo, hora);

    const descripcion = document.createElement('p');
    descripcion.className = 'break-words text-pequeno';
    descripcion.textContent = evento.descripcion ?? '';

    const detalle = document.createElement('p');
    detalle.className = 'truncate text-xs text-gris';
    detalle.textContent = [
        evento.usuario ? `@${evento.usuario.nombreUsuario} (#${evento.usuario.id})` : 'Sin usuario',
        evento.ip,
        evento.traceId ? `traceId ${evento.traceId}` : null,
    ].filter(Boolean).join(' · ');
    detalle.title = JSON.stringify(evento.datos);

    cuerpo.append(arriba, descripcion, detalle);
    fila.append(punto, cuerpo);

    return fila;
}

function filtrosEventos() {
    const formulario = pantalla.querySelector('[data-filtros-bitacora]');
    const consulta = new URLSearchParams();

    for (const campo of ['nivel', 'tipo', 'desde', 'hasta', 'usuarioId']) {
        const valor = formulario.elements[campo].value.trim();
        if (valor) consulta.set(campo, valor);
    }

    return consulta;
}

/** Carga una página de la bitácora; al cambiar filtros vuelve a la primera. */
async function cargarEventos(reiniciar) {
    const estado = pantalla.querySelector('[data-eventos-estado]');
    const lista = pantalla.querySelector('[data-eventos]');
    const paginas = pantalla.querySelector('[data-eventos-paginas]');
    const actual = ++consultaEventos;

    if (reiniciar) paginaEventos = 1;

    const consulta = filtrosEventos();
    consulta.set('pagina', paginaEventos);
    consulta.set('porPagina', 10);

    try {
        const datos = await api.get(`/admin/eventos?${consulta}`);
        if (actual !== consultaEventos) return;

        const filas = datos.eventos.map(filaEvento);
        lista.replaceChildren(...filas);

        estado.hidden = lista.children.length > 0;
        estado.textContent = 'No hay eventos con esos filtros.';
        ultimaPaginaEventos = datos.ultimaPagina;
        paginas.hidden = ultimaPaginaEventos <= 1;
        paginas.querySelector('[data-eventos-pagina]').textContent = `Página ${datos.pagina} de ${ultimaPaginaEventos}`;
        paginas.querySelector('[data-eventos-anterior]').disabled = datos.pagina <= 1;
        paginas.querySelector('[data-eventos-siguiente]').disabled = datos.pagina >= ultimaPaginaEventos;
    } catch (error) {
        if (actual !== consultaEventos) return;

        estado.hidden = false;
        estado.textContent = error.errores ? Object.values(error.errores)[0][0] : error.message;
    }
}

// ---- Arranque -------------------------------------------------------------------------------

if (pantalla && api.sesion.exigir()) {
    if (esAdministrador()) {
        let espera = null;
        const buscador = pantalla.querySelector('[data-buscar-usuarios]');

        buscador.addEventListener('input', () => {
            clearTimeout(espera);
            espera = setTimeout(() => {
                paginaUsuarios = 1;
                void cargarUsuarios(); // atrapa sus propios errores
            }, ESPERA_BUSQUEDA_MS);
        });

        buscador.addEventListener('submit', (evento) => {
            evento.preventDefault();
            clearTimeout(espera);
            paginaUsuarios = 1;
            void cargarUsuarios();
        });

        pantalla.querySelector('[data-pagina-anterior]').addEventListener('click', () => {
            paginaUsuarios = Math.max(1, paginaUsuarios - 1);
            void cargarUsuarios();
        });

        pantalla.querySelector('[data-pagina-siguiente]').addEventListener('click', () => {
            paginaUsuarios = Math.min(ultimaPaginaUsuarios, paginaUsuarios + 1);
            void cargarUsuarios();
        });

        pantalla.querySelector('[data-usuarios]').addEventListener('change', (evento) => {
            if (evento.target.matches('input[data-usuario]')) void cambiarCuenta(evento.target);
        });

        const filtros = pantalla.querySelector('[data-filtros-bitacora]');
        filtros.addEventListener('submit', (evento) => {
            evento.preventDefault();
            void cargarEventos(true);
        });
        filtros.addEventListener('reset', () => setTimeout(() => cargarEventos(true)));

        pantalla.querySelector('[data-eventos-anterior]').addEventListener('click', () => {
            paginaEventos = Math.max(1, paginaEventos - 1);
            void cargarEventos(false);
        });
        pantalla.querySelector('[data-eventos-siguiente]').addEventListener('click', () => {
            paginaEventos = Math.min(ultimaPaginaEventos, paginaEventos + 1);
            void cargarEventos(false);
        });

        void cargarUsuarios();
        void cargarEventos(true);
    } else {
        // La API igual responde 403: esto solo evita mostrar una pantalla vacía
        location.assign('/chats');
    }
}
