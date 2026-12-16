import { api } from './api';
import { realtime } from './realtime';

const ESPERA_PARA_LEER_MS = 4000;

realtime.on('cuenta.suspendida', () => {
    setTimeout(() => {
        api.sesion.borrar();
        realtime.desconectar();
        location.assign('/login');
    }, ESPERA_PARA_LEER_MS);
});
