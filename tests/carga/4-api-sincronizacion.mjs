import { config, resumen } from './pusher-minimo.mjs';

const semilla = JSON.parse(process.argv[2]);
const { conversacionId, mensajes: TOTAL } = semilla;

async function pedir(metodo, ruta, token, cuerpo) {
    const inicio = performance.now();
    const respuesta = await fetch(`${config.api}${ruta}`, {
        method: metodo,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    });
    const datos = await respuesta.json();

    if (!respuesta.ok) {
        throw new Error(`${metodo} ${ruta} respondió ${respuesta.status}: ${JSON.stringify(datos)}`);
    }

    return { datos, ms: performance.now() - inicio };
}

async function enParalelo(tareas, simultaneas) {
    const resultados = [];
    let siguiente = 0;

    async function trabajador() {
        if (siguiente >= tareas.length) {
            return;
        }

        const i = siguiente++;
        resultados[i] = await tareas[i]().catch((error) => ({ error: error.message }));
        await trabajador();
    }

    await Promise.all(Array.from({ length: simultaneas }, () => trabajador()));

    return resultados;
}

async function sincronizarDesde(desde, token, msPaginas, seqs) {
    const { datos, ms } = await pedir('GET', `/sync?desde[${conversacionId}]=${desde}`, token);
    msPaginas.push(ms);
    datos.mensajes.forEach((m) => seqs.push(m.seq));

    if (datos.hayMas) {
        await sincronizarDesde(datos.mensajes.at(-1).seq, token, msPaginas, seqs);
    }
}

const [a, b] = await Promise.all(semilla.usuarios.map(({ email }) => pedir('POST', '/auth/login', null, { email, password: semilla.password })));
const tokenA = a.datos.tokenAcceso;
const tokenB = b.datos.tokenAcceso;

const msPaginas = [];
const seqs = [];
const inicioSync = performance.now();
await sincronizarDesde(0, tokenB, msPaginas, seqs);

const msSyncTotal = performance.now() - inicioSync;
const enOrden = seqs.every((seq, i) => seq === i + 1);

const inicioConcurrente = performance.now();
const primeras = await Promise.all(Array.from({ length: 50 }, (_, i) => pedir('GET', `/sync?desde[${conversacionId}]=0`, i % 2 ? tokenA : tokenB)
    .catch((error) => ({ error: error.message }))));
const msConcurrente = performance.now() - inicioConcurrente;

const hastas = Array.from({ length: 500 }, () => 1 + Math.floor(Math.random() * TOTAL));
const inicioLeido = performance.now();
const leidos = await enParalelo(hastas.map((hastaSeq) => () => pedir('POST', `/conversaciones/${conversacionId}/leido`, tokenB, { hastaSeq })), 50);
const msLeido = performance.now() - inicioLeido;
const final = await pedir('POST', `/conversaciones/${conversacionId}/leido`, tokenB, { hastaSeq: 1 });

const erroresLeido = leidos.filter((r) => r.error);
const erroresPrimeras = primeras.filter((r) => r.error);

console.log(JSON.stringify({
    prueba: 'API con 10 000 mensajes',
    mensajesSembrados: TOTAL,
    msLogin: resumen([a.ms, b.ms]),
    sincronizacion: {
        paginas: msPaginas.length,
        mensajesRecibidos: seqs.length,
        enOrdenSinHuecosNiRepetidos: enOrden && seqs.length === TOTAL,
        msTotal: Math.round(msSyncTotal),
        msPorPagina: resumen(msPaginas),
    },
    sincronizacionConcurrente: {
        peticiones: primeras.length,
        errores: erroresPrimeras.length,
        msTotal: Math.round(msConcurrente),
        msPorPeticion: resumen(primeras.filter((r) => !r.error).map((r) => r.ms)),
    },
    leidoConcurrente: {
        peticiones: hastas.length,
        simultaneas: 50,
        errores: erroresLeido.length,
        primerError: erroresLeido[0]?.error,
        peticionesPorSegundo: Math.round((hastas.length / msLeido) * 1000),
        msPorPeticion: resumen(leidos.filter((r) => !r.error).map((r) => r.ms)),
        mayorEnviado: Math.max(...hastas),
        cursorFinal: final.datos.leidoHastaSeq,
        entregadoFinal: final.datos.entregadoHastaSeq,
    },
    ok: enOrden && seqs.length === TOTAL && erroresPrimeras.length === 0 && erroresLeido.length === 0
        && final.datos.leidoHastaSeq === Math.max(...hastas),
}, null, 2));
