// Reconexión con espera exponencial (Jeancarlo).
// Falacia 1.1.4: "la red es confiable". Si el WebSocket se cae, no se reintenta en bucle:
// se espera 1, 2, 4, 8, 16 y como máximo 30 s entre intentos, y al conectar vuelve a 1 s.
//
// pusher-js trae su propio reintento; aquí se detiene y se usa esta espera para que el
// usuario vea cuánto falta (banner "Reconectando en 4 s…").

export const ESPERAS = [1, 2, 4, 8, 16, 30]; // segundos

/** Segundos a esperar antes del intento número `intento` (empieza en 0). */
export function esperaDelIntento(intento) {
    return ESPERAS[Math.min(intento, ESPERAS.length - 1)];
}

/**
 * Vigila la conexión de pusher-js y reconecta con espera exponencial.
 *
 * @param {object} pusher  instancia de Pusher (echo.connector.pusher)
 * @param {object} avisos
 * @param {(segundos: number) => void} [avisos.alEsperar]  se perdió la conexión; se reintenta en `segundos`
 * @param {() => void} [avisos.alIntentar]  empieza un intento
 * @param {() => void} [avisos.alReconectar]  volvió la conexión después de perderse
 * @returns {() => void} función para dejar de vigilar (antes de desconectar a propósito)
 */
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

        // Se corta el reintento propio de pusher-js para usar la espera de arriba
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

    // Si el sistema avisa que volvió la red, no se espera a que termine la cuenta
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
