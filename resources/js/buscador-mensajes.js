// Búsqueda de mensajes por palabra clave (Saray): GET /mensajes/buscar?q=.
//
// Mientras el campo tiene texto, los resultados reemplazan a la lista de chats. Cada resultado
// abre su chat y lleva hasta el mensaje. Las coincidencias llegan entre los caracteres \u0002 y
// \u0003: el fragmento se pone como texto y solo esas partes van dentro de <mark>, así el
// contenido de un mensaje nunca se interpreta como HTML.

import { api, sesion } from './api';
import { chat } from './chat';
import { listaChats } from './lista-chats';

const MINIMO = 2;
const ESPERA_MS = 300;

const pantalla = document.getElementById('pantalla-chats');
const formulario = pantalla?.querySelector('[data-buscador]');
const campo = formulario?.elements.q;
const zona = pantalla?.querySelector('[data-zona-busqueda]');
const estado = zona?.querySelector('[data-busqueda-estado]');
const resultados = zona?.querySelector('[data-resultados]');

const formatoFecha = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short' });

let espera = null;
let ultimaBusqueda = 0; // descarta las respuestas que llegan después de una búsqueda más nueva

function mostrarZona(buscando) {
    zona.hidden = !buscando;
    pantalla.querySelectorAll('[data-solo-lista]').forEach((el) => {
        el.hidden = buscando;
    });
}

/** "texto \u0002palabra\u0003 texto" -> nodos de texto y <mark>. */
function resaltar(fragmento) {
    const nodos = [];

    fragmento.split('\u0002').forEach((parte, i) => {
        if (i === 0) {
            nodos.push(document.createTextNode(parte));
            return;
        }

        const [encontrado, resto = ''] = parte.split('\u0003');
        const marca = document.createElement('mark');
        marca.className = 'rounded bg-limon px-0.5 text-tinta';
        marca.textContent = encontrado;
        nodos.push(marca, document.createTextNode(resto));
    });

    return nodos;
}

function crearResultado(resultado) {
    const fila = document.createElement('li');
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.dataset.conversacion = resultado.conversacionId;
    boton.dataset.seq = resultado.seq;
    // Guía: cielo para los resultados de búsqueda
    boton.className = 'flex w-full flex-col gap-0.5 rounded-campo bg-cielo px-4 py-2.5 text-left transition duration-200 ease-suave hover:-translate-y-0.5';

    const arriba = document.createElement('span');
    arriba.className = 'flex items-baseline justify-between gap-2';

    const nombre = document.createElement('span');
    nombre.className = 'truncate text-pequeno font-medium';
    nombre.textContent = resultado.conversacionNombre;

    const fecha = document.createElement('time');
    fecha.className = 'shrink-0 text-etiqueta font-normal';
    fecha.dateTime = resultado.creadoEn;
    fecha.textContent = formatoFecha.format(new Date(resultado.creadoEn));

    arriba.append(nombre, fecha);

    const texto = document.createElement('span');
    texto.className = 'line-clamp-2 text-pequeno font-normal';

    const autor = resultado.emisorId === sesion.usuario()?.id ? 'Tú' : resultado.emisorNombre;
    texto.append(document.createTextNode(`${autor}: `), ...resaltar(resultado.fragmento));

    boton.append(arriba, texto);
    fila.append(boton);

    return fila;
}

async function buscar(q) {
    const numero = ++ultimaBusqueda;
    estado.hidden = false;
    estado.textContent = 'Buscando…';

    try {
        const { resultados: lista } = await api.get(`/mensajes/buscar?q=${encodeURIComponent(q)}`);
        if (numero !== ultimaBusqueda) return;

        resultados.replaceChildren(...lista.map(crearResultado));
        estado.hidden = lista.length > 0;
        estado.textContent = 'No hay mensajes con esas palabras.';
    } catch (error) {
        if (numero !== ultimaBusqueda) return;

        resultados.replaceChildren();
        estado.textContent = error.message;
    }
}

function alEscribir() {
    clearTimeout(espera);
    const q = campo.value.trim();

    if (q.length < MINIMO) {
        ultimaBusqueda++;
        resultados.replaceChildren();
        estado.textContent = q.length === 0 ? '' : 'Escribe al menos 2 caracteres.';
        estado.hidden = q.length === 0;
        mostrarZona(q.length > 0);
        return;
    }

    mostrarZona(true);
    espera = setTimeout(() => buscar(q), ESPERA_MS);
}

if (formulario && sesion.token()) {
    campo.addEventListener('input', alEscribir);

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        clearTimeout(espera);
        // buscar() atrapa sus propios errores
        if (campo.value.trim().length >= MINIMO) void buscar(campo.value.trim());
    });

    // Escape borra la búsqueda y vuelve a la lista
    campo.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            campo.value = '';
            alEscribir();
        }
    });

    resultados.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-conversacion]');
        if (!boton) return;

        await listaChats.abrir(Number(boton.dataset.conversacion));
        await chat.irA(Number(boton.dataset.seq));
    });
}
