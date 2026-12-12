// Prueba 1: 1 000 conexiones y desconexiones simultáneas (RNF-01, RNF-02).
// Abre todas a la vez, espera el connection_established de cada una, las cierra todas a la vez
// y comprueba que el servidor sigue aceptando conexiones.
//
//   docker compose exec vite node tests/carga/1-conexiones-simultaneas.mjs [cantidad]

import { conectar, esperar, resumen } from './pusher-minimo.mjs';

const CANTIDAD = Number(process.argv[2] ?? 1000);

const inicio = performance.now();
const resultados = await Promise.allSettled(Array.from({ length: CANTIDAD }, () => conectar()));
const msApertura = performance.now() - inicio;

const abiertas = resultados.filter((r) => r.status === 'fulfilled').map((r) => r.value);
const fallidas = resultados.length - abiertas.length;
const sociosUnicos = new Set(abiertas.map((c) => c.socketId)).size;

const inicioCierre = performance.now();
await Promise.all(abiertas.map(({ ws }) => new Promise((resolve) => {
    ws.addEventListener('close', resolve);
    ws.close();
})));
const msCierre = performance.now() - inicioCierre;

await esperar(500);
let sigueAceptando = false;
try {
    const nueva = await conectar();
    nueva.ws.close();
    sigueAceptando = true;
} catch {
    sigueAceptando = false;
}

console.log(JSON.stringify({
    prueba: 'conexiones simultáneas',
    pedidas: CANTIDAD,
    abiertas: abiertas.length,
    fallidas,
    socketIdsUnicos: sociosUnicos,
    msHastaTodasAbiertas: Math.round(msApertura),
    msPorConexion: resumen(abiertas.map((c) => c.ms)),
    msHastaTodasCerradas: Math.round(msCierre),
    sigueAceptandoDespues: sigueAceptando,
    ok: fallidas === 0 && sociosUnicos === CANTIDAD && sigueAceptando,
}, null, 2));
