import { vigilarReconexion } from '../../resources/js/reconexion.js';
import { config, conectar, suscribir } from './pusher-minimo.mjs';

const ACTIVIDAD_MS = 30000;
const PONG_MS = 30000;
const CONECTAR_MS = 10000;

const anotar = (evento, datos = {}) => console.log(JSON.stringify({ t: Date.now(), evento, ...datos }));

class PusherMinimo {
    constructor(alConectar) {
        this.alConectar = alConectar;
        this.oyentes = new Set();
        this.ws = null;
        this.temporizadores = {};
        this.connection = {
            state: 'initialized',
            bind: (_, oyente) => this.oyentes.add(oyente),
            unbind: (_, oyente) => this.oyentes.delete(oyente),
        };
    }

    cambiar(estado) {
        const previous = this.connection.state;

        if (previous === estado) {
            return;
        }

        this.connection.state = estado;
        anotar('estado', { de: previous, a: estado });
        this.oyentes.forEach((oyente) => oyente({ previous, current: estado }));
    }

    limpiar() {
        Object.values(this.temporizadores).forEach(clearTimeout);
        this.temporizadores = {};

        if (this.ws) {
            this.ws.onclose = null;
            this.ws.close();
            this.ws = null;
        }
    }

    connect() {
        if (['connecting', 'connected'].includes(this.connection.state)) {
            return;
        }

        this.cambiar('connecting');

        conectar({ timeoutMs: CONECTAR_MS })
            .then(async ({ ws, socketId }) => {
                if (this.connection.state !== 'connecting') {
                    ws.close();

                    return;
                }

                this.ws = ws;
                ws.addEventListener('message', () => this.vigilarActividad());
                ws.onclose = () => this.perdida('el socket se cerró');
                this.vigilarActividad();
                this.cambiar('connected');
                await this.alConectar(ws, socketId);
            })
            .catch((error) => {
                if (this.connection.state === 'connecting') {
                    anotar('fallo', { causa: error.message });
                    this.cambiar('unavailable');
                }
            });
    }

    disconnect() {
        this.limpiar();
        this.cambiar('disconnected');
    }

    vigilarActividad() {
        clearTimeout(this.temporizadores.actividad);
        clearTimeout(this.temporizadores.pong);
        this.temporizadores.actividad = setTimeout(() => {
            this.ws?.send(JSON.stringify({ event: 'pusher:ping', data: {} }));
            this.temporizadores.pong = setTimeout(() => this.perdida('no llegó el pong'), PONG_MS);
        }, ACTIVIDAD_MS);
    }

    perdida(causa) {
        anotar('perdida', { causa });
        this.limpiar();
        this.cambiar('connecting');
    }
}

async function pedir(metodo, ruta, token, cuerpo) {
    const respuesta = await fetch(`${config.api}${ruta}`, {
        method: metodo,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    });

    if (!respuesta.ok) {
        throw new Error(`${metodo} ${ruta} respondió ${respuesta.status}`);
    }

    return respuesta.json();
}

if (process.argv[2] === '--resumir') {
    const corte = Number(process.argv[3]);
    const vuelta = Number(process.argv[4]);
    const lineas = (await new Response(process.stdin).text()).split('\n').filter((l) => l.startsWith('{')).map((l) => JSON.parse(l));
    const primero = (evento, filtro = () => true) => lineas.find((l) => l.evento === evento && l.t >= corte && filtro(l));
    const deteccion = primero('perdida');
    const reconexion = primero('reconectado');
    const sincronizado = primero('sincronizado');
    const estado = primero('evento-recibido');

    console.log(JSON.stringify({
        prueba: 'corte de red',
        segundosSinRed: Math.round((vuelta - corte) / 1000),
        segundosHastaDetectarCorte: deteccion && Math.round((deteccion.t - corte) / 100) / 10,
        causaDeteccion: deteccion?.causa,
        esperasEntreIntentos: lineas.filter((l) => l.evento === 'espera' && l.t >= corte).map((l) => l.segundos),
        intentosDuranteElCorte: lineas.filter((l) => l.evento === 'intento' && l.t >= corte && l.t < vuelta).length,
        segundosDesdeVueltaHastaReconectar: reconexion && Math.round((reconexion.t - vuelta) / 100) / 10,
        sincronizacion: sincronizado && { mensajes: sincronizado.mensajes, desdeSeq: sincronizado.desdeSeq, hastaSeq: sincronizado.hastaSeq, ms: sincronizado.ms },
        eventoEnVivoTrasReconectar: estado ? { tipo: estado.tipo, msDesdeReconexion: estado.t - reconexion.t } : null,
        ok: Boolean(deteccion && reconexion && sincronizado && estado),
    }, null, 2));
    process.exit(0);
}

const semilla = JSON.parse(process.argv[2]);
const { conversacionId } = semilla;
const [a, b] = await Promise.all(semilla.usuarios.map(({ email }) => pedir('POST', '/auth/login', null, { email, password: semilla.password })));
const canal = `private-usuario.${b.usuario.id}`;
let ultimoSeq = semilla.mensajes;
let yaConecto = false;

const pusher = new PusherMinimo(async (ws, socketId) => {
    await suscribir(ws, socketId, canal);

    ws.addEventListener('message', (evento) => {
        const datos = JSON.parse(evento.data);

        if (datos.event === 'mensaje.estado') {
            anotar('evento-recibido', { tipo: datos.event, payload: JSON.parse(datos.data).payload });
            setTimeout(() => process.exit(0), 200);
        }
    });

    if (!yaConecto) {
        yaConecto = true;
        anotar('listo', { canal });
    }
});

vigilarReconexion(pusher, {
    alEsperar: (segundos) => anotar('espera', { segundos }),
    alIntentar: () => anotar('intento'),
    alReconectar: async () => {
        anotar('reconectado');

        const inicio = performance.now();
        const { mensajes, hayMas } = await pedir('GET', `/sync?desde[${conversacionId}]=${ultimoSeq}`, b.tokenAcceso);
        anotar('sincronizado', {
            mensajes: mensajes.length,
            desdeSeq: mensajes[0]?.seq,
            hastaSeq: mensajes.at(-1)?.seq,
            hayMas,
            ms: Math.round(performance.now() - inicio),
        });
        ultimoSeq = mensajes.at(-1)?.seq ?? ultimoSeq;

        await new Promise((resolve) => setTimeout(resolve, 500));
        await pedir('POST', `/conversaciones/${conversacionId}/leido`, a.tokenAcceso, { hastaSeq: ultimoSeq });
    },
});

pusher.connect();
setTimeout(() => {
    anotar('sin-terminar');
    process.exit(1);
}, 10 * 60 * 1000);
