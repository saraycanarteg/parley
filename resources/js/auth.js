import { api } from './api';
import { alEnviar } from './formularios';

const DESPUES_DE_ENTRAR = '/chats';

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
    const aviso = new URLSearchParams(location.search).get('aviso');
    login.querySelectorAll('[data-aviso]').forEach((texto) => (texto.hidden = texto.dataset.aviso !== aviso));

    alEnviar(login, async (datos) => {
        api.sesion.guardar(await api.post('/auth/login', datos));
        location.assign(DESPUES_DE_ENTRAR);
    });
}

const retornoGoogle = document.getElementById('retorno-google');
if (retornoGoogle) {
    const datos = new URLSearchParams(location.hash.slice(1));
    history.replaceState(null, '', location.pathname);

    let usuario = null;
    try {
        usuario = JSON.parse(datos.get('usuario'));
    } catch {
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
    marcarReglas(registro, clave.value);

    alEnviar(registro, async (datos) => {
        await api.post('/auth/registro', datos);
        location.assign('/login?aviso=registrado');
    });
}
