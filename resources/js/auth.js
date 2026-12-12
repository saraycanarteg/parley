// Pantallas de inicio de sesión y registro (Dome).
import { api } from './api';
import { alEnviar } from './formularios';

// Todavía no hay pantalla de chats: se entra al perfil. Cambiar aquí cuando llegue el panel.
const DESPUES_DE_ENTRAR = '/perfil';

// Las mismas reglas que valida el servidor (RegistroRequest)
const REGLAS = {
    largo: (clave) => [...clave].length >= 8,
    mayuscula: (clave) => /\p{Lu}/u.test(clave),
    numero: (clave) => /\d/.test(clave),
};

function marcarReglas(formulario, clave) {
    formulario.querySelectorAll('[data-regla]').forEach((item) => {
        const cumplida = REGLAS[item.dataset.regla](clave);
        item.dataset.cumplida = cumplida;
        item.querySelector('[data-estado]').textContent = cumplida ? 'cumplido' : 'pendiente';
    });
}

const login = document.getElementById('form-login');
if (login) {
    // Avisos que llegan en la URL: ?aviso=registrado (cuenta creada) o ?aviso=vencida (se perdió la sesión)
    const aviso = new URLSearchParams(location.search).get('aviso');
    login.querySelectorAll('[data-aviso]').forEach((texto) => (texto.hidden = texto.dataset.aviso !== aviso));

    alEnviar(login, async (datos) => {
        api.sesion.guardar(await api.post('/auth/login', datos));
        location.assign(DESPUES_DE_ENTRAR);
    });
}

// Página adonde vuelve el navegador después de entrar con Google: GoogleController deja la sesión en el fragmento (#)
const retornoGoogle = document.getElementById('retorno-google');
if (retornoGoogle) {
    const datos = new URLSearchParams(location.hash.slice(1));
    history.replaceState(null, '', location.pathname); // los tokens no se quedan en la barra de direcciones

    let usuario = null;
    try {
        usuario = JSON.parse(datos.get('usuario'));
    } catch {
        // sin usuario válido no hay sesión
    }

    if (datos.get('tokenAcceso') && datos.get('tokenRefresco') && usuario) {
        api.sesion.guardar({ tokenAcceso: datos.get('tokenAcceso'), tokenRefresco: datos.get('tokenRefresco'), usuario });
        location.replace(DESPUES_DE_ENTRAR);
    } else {
        retornoGoogle.querySelector('[data-retorno-espera]').hidden = true;
        retornoGoogle.querySelectorAll('[data-retorno-error]').forEach((elemento) => (elemento.hidden = false));
    }
}

const registro = document.getElementById('form-registro');
if (registro) {
    const clave = registro.elements.password;
    clave.addEventListener('input', () => marcarReglas(registro, clave.value));
    marcarReglas(registro, clave.value); // por si el navegador la autocompletó

    alEnviar(registro, async (datos) => {
        await api.post('/auth/registro', datos);
        location.assign('/login?aviso=registrado');
    });
}
