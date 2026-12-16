export function limpiarErrores(formulario) {
    formulario.querySelectorAll('[data-error-de], [data-error-general]').forEach((mensaje) => (mensaje.hidden = true));
    formulario.querySelectorAll('[aria-invalid]').forEach((campo) => campo.removeAttribute('aria-invalid'));
}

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

export function alEnviar(formulario, accion, { reactivar = false } = {}) {
    const boton = formulario.querySelector('[type="submit"]');

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores(formulario);

        boton.disabled = true;

        try {
            await accion(Object.fromEntries(new FormData(formulario)));
            if (reactivar) boton.disabled = false;
        } catch (error) {
            mostrarErrores(formulario, error);
            boton.disabled = false;
        }
    });

    boton.disabled = false;
}
