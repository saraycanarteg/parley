// Banner limón de conexión (Jeancarlo): "Reconectando en 4 s…".
// Se crea solo la primera vez que hace falta, así ninguna vista tiene que incluirlo.

let banner = null;
let cuentaAtras = null;

function elemento() {
    if (banner) {
        return banner;
    }

    banner = document.createElement('div');
    banner.setAttribute('role', 'status');
    banner.className = 'pointer-events-none fixed inset-x-0 top-3 z-50 flex justify-center px-4';
    banner.hidden = true;
    banner.innerHTML = `
        <p class="animate-aparecer rounded-full bg-limon px-5 py-2 text-pequeno font-medium text-tinta shadow-sm">
            <span data-texto aria-hidden="true"></span>
            <span class="sr-only">Se perdió la conexión. Reconectando.</span>
        </p>`;
    document.body.append(banner);

    return banner;
}

function mostrar(texto) {
    const caja = elemento();
    caja.querySelector('[data-texto]').textContent = texto;
    caja.hidden = false;
}

export const bannerConexion = {
    /** Muestra "Reconectando en N s…" y descuenta cada segundo. */
    esperar(segundos) {
        clearInterval(cuentaAtras);
        let quedan = segundos;
        mostrar(`Reconectando en ${quedan} s…`);

        cuentaAtras = setInterval(() => {
            quedan -= 1;

            if (quedan <= 0) {
                bannerConexion.intentando();
                return;
            }

            mostrar(`Reconectando en ${quedan} s…`);
        }, 1000);
    },

    intentando() {
        clearInterval(cuentaAtras);
        mostrar('Reconectando…');
    },

    ocultar() {
        clearInterval(cuentaAtras);

        if (banner) {
            banner.hidden = true;
        }
    },
};
