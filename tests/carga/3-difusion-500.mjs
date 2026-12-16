// Prueba 3: 500 conexiones suscritas y 100 mensajes por segundo (RNF-01, RNF-03).
// Cada conexión es un usuario en su canal private-usuario.{id}. Cada mensaje va a dos usuarios
// al azar (remitente y destinatario, como un chat directo) por la API HTTP de Reverb, el mismo
// camino que usa Laravel al difundir. Se mide desde que se publica hasta que llega a cada socket.
//
//   docker compose exec vite node tests/carga/3-difusion-500.mjs [conexiones] [mensajesPorSegundo] [segundos]

import { conectar, esperar, publicar, resumen, suscribir } from './pusher-minimo.mjs';

const CONEXIONES = Number(process.argv[2] ?? 500);
const POR_SEGUNDO = Number(process.argv[3] ?? 100);
const SEGUNDOS = Number(process.argv[4] ?? 30);
const TOTAL = POR_SEGUNDO * SEGUNDOS;
const ID_BASE = 900000; // ids que no chocan con usuarios reales

const latencias = [];
const recibidosPorMensaje = new Map();

const conexiones = await Promise.all(Array.from({ length: CONEXIONES }, async (_, i) => {
    const conexion = await conectar();
    const canal = `private-usuario.${ID_BASE + i}`;
    await suscribir(conexion.ws, conexion.socketId, canal);

    conexion.ws.addEventListener('message', (evento) => {
        const datos = JSON.parse(evento.data);

        if (datos.event === 'mensaje.enviado') {
            const sobre = JSON.parse(datos.data);
            latencias.push(performance.now() - sobre.payload.publicadoEn);
            recibidosPorMensaje.set(sobre.id, (recibidosPorMensaje.get(sobre.id) ?? 0) + 1);
        }
    });

    return conexion;
}));

const msPublicacion = [];
const erroresPublicacion = [];

/** Publica sin detener el ritmo y anota cuánto tardó o el error. */
async function publicarYMedir(canales, sobre) {
    const t = performance.now();

    try {
        await publicar(canales, 'mensaje.enviado', sobre);
        msPublicacion.push(performance.now() - t);
    } catch (error) {
        erroresPublicacion.push(error.message);
    }
}

let msUltimoEnvio = 0;

/**
 * Publica el mensaje n en su instante (n / POR_SEGUNDO desde el inicio). Cada mensaje tiene su
 * propio temporizador, así el ritmo no depende de cuánto tarde en responder la publicación anterior.
 */
async function publicarEnSuTurno(n, inicio) {
    await esperar((n * 1000) / POR_SEGUNDO);
    msUltimoEnvio = Math.max(msUltimoEnvio, performance.now() - inicio);

    const a = Math.floor(Math.random() * CONEXIONES);
    const b = (a + 1 + Math.floor(Math.random() * (CONEXIONES - 1))) % CONEXIONES;
    const sobre = {
        v: 1,
        type: 'mensaje.enviado',
        id: `carga-${n}`,
        timestamp: new Date().toISOString(),
        payload: { conversacionId: n, seq: n, texto: 'hola '.repeat(10), publicadoEn: performance.now() },
    };

    await publicarYMedir([`private-usuario.${ID_BASE + a}`, `private-usuario.${ID_BASE + b}`], sobre);
}

const inicio = performance.now();
await Promise.all(Array.from({ length: TOTAL }, (_, n) => publicarEnSuTurno(n, inicio)));
await esperar(3000); // deja llegar los últimos

const esperados = TOTAL * 2;
const recibidos = latencias.length;
const duplicados = [...recibidosPorMensaje.values()].filter((veces) => veces > 2).length;

console.log(JSON.stringify({
    prueba: 'difusión con carga',
    conexiones: CONEXIONES,
    mensajesPorSegundoPedidos: POR_SEGUNDO,
    mensajesPorSegundoLogrados: Math.round(((TOTAL - 1) / msUltimoEnvio) * 1000 * 10) / 10,
    mensajes: TOTAL,
    entregasEsperadas: esperados,
    entregasRecibidas: recibidos,
    perdidas: esperados - recibidos,
    duplicados,
    erroresPublicacion: erroresPublicacion.length,
    primerError: erroresPublicacion[0],
    msPublicacionHttp: resumen(msPublicacion),
    msLatenciaEntrega: resumen(latencias),
    ok: recibidos === esperados && erroresPublicacion.length === 0,
}, null, 2));

conexiones.forEach(({ ws }) => ws.close());
