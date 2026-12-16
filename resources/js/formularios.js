// Helpers de los formularios que llaman a la API (Dome): errores por campo y envío sin dobles clics.
// Los usan auth.js (inicio de sesión y registro) y perfil.js.

export function limpiarErrores(formulario) {
    formulario.querySelectorAll('[data-error-de], [data-error-general]').forEach((mensaje) => (mensaje.hidden = true));
    formulario.querySelectorAll('[aria-invalid]').forEach((campo) => campo.removeAttribute('aria-invalid'));
}

// Cada error va bajo su campo (ver x-campo); si no pertenece a ninguno, va arriba
export function mostrarErrores(formulario, error) {
    const conCampo = Object.entries(error.errores ?? {}).filter(([nombre, textos]) => {
        const mensaje = formulario.querySelector(`[data-error-de="${nombre}"]`);
        if (!mensaje) return false;

        mensaje.querySelector('[data-texto]').textContent = textos[0];
        mensaje.hidden = false;
        formulario.elements[nombre].setAttribute('aria-invalid', 'true');
        return true;
    });

    if (conCampo.length > 0) {
        formulario.querySelector('[aria-invalid="true"]').focus();
        return;
    }

    const general = formulario.querySelector('[data-error-general]');
    general.textContent = error.message;
    general.hidden = false;
}

/**
 * Envía el formulario a `accion(datos)`, con el botón deshabilitado mientras tanto.
 * Si sale bien lo deja deshabilitado (la pantalla se va a otra página); con { reactivar: true }
 * lo habilita otra vez (la pantalla se queda).
 */
export function alEnviar(formulario, accion, { reactivar = false } = {}) {
    const boton = formulario.querySelector('[type="submit"]');

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores(formulario);

        boton.disabled = true; // evita el doble envío

        try {
            await accion(Object.fromEntries(new FormData(formulario)));
            if (reactivar) boton.disabled = false;
        } catch (error) {
            mostrarErrores(formulario, error);
            boton.disabled = false;
        }
    });

    // Llega deshabilitado desde Blade: hasta aquí un envío habría ido al servidor sin JS (405)
    boton.disabled = false;
}
