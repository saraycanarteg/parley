export const ESPERAS = [1, 2, 4, 8, 16, 30];

export function esperaDelIntento(intento) {
    return ESPERAS[Math.min(intento, ESPERAS.length - 1)];
}

export function vigilarReconexion(pusher, { alEsperar = () => {}, alIntentar = () => {}, alReconectar = () => {} } = {}) {
    let intento = 0;
    let temporizador = null;
    let seCayo = false;
    let desconectandoNosotros = false;

    function intentarAhora() {
        clearTimeout(temporizador);
        temporizador = null;
        alIntentar();
        pusher.connect();
    }

    function programarIntento() {
        if (temporizador) {
            return;
        }

        seCayo = true;
        const espera = esperaDelIntento(intento);
        intento += 1;

        desconectandoNosotros = true;
        pusher.disconnect();
        desconectandoNosotros = false;

        alEsperar(espera);
        temporizador = setTimeout(intentarAhora, espera * 1000);
    }

    function alCambiarEstado({ previous, current }) {
        if (current === 'connected') {
            intento = 0;

            if (seCayo) {
                seCayo = false;
                alReconectar();
            }

            return;
        }

        const sePerdio = current === 'unavailable'
            || current === 'failed'
            || (current === 'connecting' && previous === 'connected')
            || (current === 'disconnected' && !desconectandoNosotros);

        if (sePerdio) {
            programarIntento();
        }
    }

    function alVolverLaRed() {
        if (temporizador) {
            intentarAhora();
        }
    }

    pusher.connection.bind('state_change', alCambiarEstado);
    globalThis.addEventListener?.('online', alVolverLaRed);

    return function dejarDeVigilar() {
        clearTimeout(temporizador);
        temporizador = null;
        pusher.connection.unbind('state_change', alCambiarEstado);
        globalThis.removeEventListener?.('online', alVolverLaRed);
    };
}
