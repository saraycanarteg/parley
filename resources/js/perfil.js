// Pantalla de perfil y buscador de usuarios (Dome). Habla con GET/PUT /perfil, POST /perfil/foto
// y GET /usuarios?q= a través de api.js; sin sesión lleva a /login.
import { api } from './api';
import { alEnviar } from './formularios';

const MAXIMO_FOTO = 2 * 1024 * 1024; // el servidor también lo valida
const MINIMO_BUSQUEDA = 2;
const ESPERA_BUSQUEDA_MS = 300;
const AVISO_GUARDADO_MS = 3000;

// Mancha del avatar (la misma de x-avatar): el relleno depende del color elegido
const RELLENOS = { limon: 'fill-limon', rosa: 'fill-rosa', menta: 'fill-menta', cielo: 'fill-cielo' };
const MANCHA = `
    <svg viewBox="0 0 48 48" class="size-full" aria-hidden="true">
        <path class="{relleno}" d="M23 2.5c9.5-.8 19 4.3 21.6 13.4 2.5 8.6-1.2 18.4-8.9 23.6-7.6 5.2-18.5 6.6-26.2.6C2.5 34.9.6 25.4 3.2 17.4 5.8 9.2 13.6 3.3 23 2.5Z"/>
        <ellipse cx="24.5" cy="20.5" rx="2.4" ry="3.4" class="fill-tinta" transform="rotate(-8 24.5 20.5)"/>
        <ellipse cx="32" cy="21.2" rx="2.2" ry="3.2" class="fill-tinta" transform="rotate(-5 32 21.2)"/>
    </svg>`;

/** La foto solo puede ser una dirección http(s): se descarta cualquier otro esquema (javascript:, data:…). */
function urlDeFoto(valor) {
    if (typeof valor !== 'string' || valor === '') return null;

    try {
        const url = new URL(valor, location.origin);

        return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : null;
    } catch {
        return null;
    }
}

/** Dibuja la foto de la persona o, si no tiene, su mancha de color. Solo pone texto y constantes: nada de HTML ajeno. */
function pintarAvatar(avatar, { nombre, colorAvatar, fotoUrl }) {
    avatar.setAttribute('role', 'img');
    avatar.setAttribute('aria-label', nombre);
    avatar.replaceChildren();

    const direccion = urlDeFoto(fotoUrl);

    if (direccion) {
        const foto = document.createElement('img');
        foto.src = direccion; // NOSONAR: la dirección ya pasó por urlDeFoto(): solo http y https
        foto.alt = '';
        foto.className = 'size-full rounded-full object-cover';
        avatar.append(foto);
    } else {
        avatar.insertAdjacentHTML('beforeend', MANCHA.replace('{relleno}', RELLENOS[colorAvatar] ?? RELLENOS.limon));
    }
}

function mostrarTexto(elemento, texto) {
    elemento.textContent = texto ?? '';
    elemento.hidden = !texto;
}

// ---- Mi perfil -------------------------------------------------------------------------------

function iniciarPerfil(pantalla) {
    const formulario = pantalla.querySelector('#form-perfil');
    const avatar = pantalla.querySelector('[data-avatar-perfil]');
    const entradaFoto = pantalla.querySelector('#foto');
    const botonFoto = pantalla.querySelector('[data-cambiar-foto]');
    const errorFoto = pantalla.querySelector('[data-error-foto]');
    const estadoFoto = pantalla.querySelector('[data-estado-foto]');
    const guardado = pantalla.querySelector('[data-guardado]');
    const colores = formulario.querySelectorAll('input[name="colorAvatar"]');
    let usuario = api.sesion.usuario();
    let temporizadorGuardado = null;

    function mostrar(datos) {
        usuario = datos;
        pintarAvatar(avatar, datos);
        pantalla.querySelector('[data-perfil-nombre]').textContent = datos.nombre;
        pantalla.querySelector('[data-perfil-usuario]').textContent = `@${datos.nombreUsuario}`;
        mostrarTexto(pantalla.querySelector('[data-perfil-estado]'), datos.mensajeEstado);

        formulario.elements.nombre.value = datos.nombre;
        formulario.elements.mensajeEstado.value = datos.mensajeEstado ?? '';
        formulario.elements.nombreUsuario.value = datos.nombreUsuario;
        formulario.elements.email.value = datos.email;
        colores.forEach((color) => (color.checked = color.value === datos.colorAvatar));
    }

    // Se guarda en el navegador: las demás pantallas muestran el nombre y la foto nuevos
    function recordar(datos) {
        mostrar(datos);
        api.sesion.guardar({ usuario: datos });
    }

    if (usuario) mostrar(usuario);

    // Lo guardado en el navegador puede estar viejo (otra pestaña, o el perfil cambió en otro lado)
    api.get('/perfil').then(recordar).catch(() => {
        // Si no hay conexión se queda con lo que ya tenía; si la sesión venció, api.js ya llevó a /login
    });

    // Al elegir un color se ve de inmediato en el avatar; se guarda con "Guardar cambios"
    colores.forEach((color) => color.addEventListener('change', () => {
        if (!usuario?.fotoUrl) pintarAvatar(avatar, { ...usuario, colorAvatar: color.value });
    }));

    alEnviar(formulario, async ({ nombre, mensajeEstado, colorAvatar }) => {
        clearTimeout(temporizadorGuardado);
        guardado.hidden = true;

        recordar(await api.put('/perfil', { nombre, mensajeEstado, colorAvatar }));

        guardado.hidden = false;
        temporizadorGuardado = setTimeout(() => (guardado.hidden = true), AVISO_GUARDADO_MS);
    }, { reactivar: true });

    // ---- Foto: se sube apenas se elige ----
    botonFoto.addEventListener('click', () => entradaFoto.click());

    entradaFoto.addEventListener('change', async () => {
        const archivo = entradaFoto.files[0];
        mostrarTexto(errorFoto, null);

        if (!archivo) return;

        if (archivo.size > MAXIMO_FOTO) {
            mostrarTexto(errorFoto, 'La foto pesa más de 2 MB.');
            entradaFoto.value = '';
            return;
        }

        const cuerpo = new FormData();
        cuerpo.append('foto', archivo);

        botonFoto.disabled = true;
        estadoFoto.hidden = false;

        try {
            recordar(await api.post('/perfil/foto', cuerpo));
        } catch (error) {
            mostrarTexto(errorFoto, error.errores?.foto?.[0] ?? error.message);
        } finally {
            entradaFoto.value = ''; // permite elegir la misma foto otra vez
            botonFoto.disabled = false;
            estadoFoto.hidden = true;
        }
    });

    pantalla.querySelector('[data-cerrar-sesion]').addEventListener('click', async (evento) => {
        evento.currentTarget.disabled = true;
        await api.sesion.cerrar();
        location.assign('/login');
    });
}

// ---- Buscador de usuarios -------------------------------------------------------------------

/** Una persona de los resultados. Todo va como texto, nunca como HTML. */
function filaDe(persona) {
    const fila = document.createElement('li');
    fila.className = 'flex items-center gap-3 rounded-campo bg-cielo px-4 py-3';

    const foto = document.createElement('span');
    foto.className = 'relative inline-block size-12 shrink-0';
    pintarAvatar(foto, persona);

    const textos = document.createElement('div');
    textos.className = 'min-w-0';

    const nombre = document.createElement('p');
    nombre.className = 'truncate text-cuerpo font-medium';
    nombre.textContent = persona.nombre;

    const usuario = document.createElement('p');
    usuario.className = 'truncate text-pequeno';
    usuario.textContent = `@${persona.nombreUsuario}`;

    textos.append(nombre, usuario);
    fila.append(foto, textos);

    return fila;
}

function resumenDe(texto, personas) {
    if (personas.length === 0) return `No encontramos a nadie con «${texto}».`;

    return `${personas.length} ${personas.length === 1 ? 'persona' : 'personas'}`;
}

function iniciarBuscador(pantalla) {
    const formulario = pantalla.querySelector('#form-buscar');
    const campo = formulario.elements.q;
    const ayuda = pantalla.querySelector('[data-estado-busqueda]');
    const avisoError = pantalla.querySelector('[data-error-busqueda]');
    const lista = pantalla.querySelector('[data-resultados]');
    let espera = null;
    let busqueda = 0; // la respuesta que llegue de una búsqueda vieja se descarta

    function mostrarAyuda(texto) {
        mostrarTexto(ayuda, texto);
        mostrarTexto(avisoError, null);
        lista.replaceChildren();
    }

    async function buscar() {
        const texto = campo.value.trim();
        const actual = ++busqueda;

        if ([...texto].length < MINIMO_BUSQUEDA) {
            mostrarAyuda(`Escribe al menos ${MINIMO_BUSQUEDA} caracteres para buscar.`);
            return;
        }

        mostrarAyuda('Buscando…');

        try {
            const personas = await api.get(`/usuarios?q=${encodeURIComponent(texto)}`);
            if (actual !== busqueda) return;

            mostrarTexto(ayuda, resumenDe(texto, personas));
            lista.replaceChildren(...personas.map(filaDe));
        } catch (error) {
            if (actual !== busqueda) return;

            mostrarAyuda(null);
            mostrarTexto(avisoError, error.errores?.q?.[0] ?? error.message);
        }
    }

    campo.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscar, ESPERA_BUSQUEDA_MS);
    });

    // Enter busca de inmediato
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        clearTimeout(espera);
        void buscar(); // buscar() atrapa sus propios errores
    });
}

const pantalla = document.getElementById('pantalla-perfil');

if (pantalla && api.sesion.exigir()) {
    iniciarPerfil(pantalla);
    iniciarBuscador(pantalla);
}
