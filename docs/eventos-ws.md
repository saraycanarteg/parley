# Catálogo de eventos WebSocket — Parley

Parley usa **Laravel Reverb** (protocolo Pusher). Las acciones van por HTTPS a Laravel y, después del commit en la base de datos, Reverb difunde el evento. El navegador nunca escribe en la base por el WebSocket: solo recibe eventos y envía *whispers* (avisos efímeros como "escribiendo…").

En el navegador todo pasa por `resources/js/realtime.js`: nadie usa Echo directamente.

```js
realtime.conectar();                                  // después del login
realtime.on('mensaje.estado', (payload, sobre) => {}); // escucha por tipo
realtime.escucharConversacion(7);                     // al abrir un chat
```

## 1. Formato de los eventos (RNF-09)

Todos los eventos del servidor heredan de `App\Events\EventoTiempoReal` y llegan con el mismo sobre:

```json
{
  "v": 1,
  "type": "mensaje.estado",
  "id": "5f0c3c1e-8a2b-4d0e-9a51-1d2f6b7c8e90",
  "timestamp": "2026-12-10T15:30:45.123Z",
  "payload": { }
}
```

| Campo | Tipo | Descripción |
|---|---|---|
| `v` | entero | Versión del sobre. Solo cambia si cambia esta forma. El cliente descarta versiones que no conoce. |
| `type` | texto | Nombre del evento, en minúsculas y con punto. Es también el nombre con el que Reverb lo envía (`broadcastAs`). |
| `id` | UUID | Único por evento. El cliente recuerda los últimos 500 y descarta los repetidos. |
| `timestamp` | ISO 8601, UTC, milisegundos | Cuándo se creó el evento en el servidor. |
| `payload` | objeto | Datos propios del evento. |

Reverb rechaza los mensajes de más de **4 096 bytes** (`max_message_size`).

## 2. Canales

| Canal | Quién se suscribe | Autorización | Para qué |
|---|---|---|---|
| `private-usuario.{id}` | Cada dispositivo del usuario | Danny: solo el propio usuario | Mensajes nuevos, estados, cambios en conversaciones y cuenta suspendida |
| `private-conversacion.{id}` | Quien tiene ese chat abierto | Danny: solo los participantes | "Escribiendo…" (`client-escribiendo`) |
| `presence-en-linea` | Todos los usuarios conectados | Cualquier usuario autenticado | En línea y desconectado |

Los canales se autorizan en `POST /api/broadcasting/auth` con el guard `jwt`. Sin un JWT válido no hay suscripción (401). Además, al conectarse el cliente se identifica en `POST /api/broadcasting/user-auth`, así Reverb sabe qué usuario hay detrás de cada socket.

## 3. Eventos del servidor

### `mensaje.estado` (Jeancarlo)

Un participante avanzó sus cursores de entregado o leído. Llega al canal personal de cada participante, salvo al socket que hizo la petición (`toOthers`).

```json
{
  "conversacionId": 7,
  "usuarioId": 4,
  "entregadoHastaSeq": 12,
  "leidoHastaSeq": 10
}
```

Un mensaje propio con `seq = n` está:

- **leído** si todos los demás participantes tienen `leidoHastaSeq >= n`;
- **entregado** si todos los demás tienen `entregadoHastaSeq >= n`;
- **enviado** en otro caso.

Los cursores nunca retroceden. Si llega un aviso atrasado, el cliente se queda con el mayor (`ticks.js`).

### Eventos de otros módulos

| Evento | Dueño | Canal |
|---|---|---|
| `mensaje.nuevo` | Saray | `private-usuario.{id}` de cada participante |
| `conversacion.actualizada` | Danny | `private-usuario.{id}` de cada miembro |
| `cuenta.suspendida` | Danny | `private-usuario.{id}` del usuario suspendido |

Sus payloads los documenta cada dueño en esta sección.

#### `mensaje.nuevo` (Saray)

Se difunde después del commit de `POST /api/conversaciones/{id}/mensajes`, al canal personal de cada participante activo (también al del emisor, para sus otros dispositivos). Va con `toOthers()`: el socket que envió (`X-Socket-ID`) no lo recibe, porque ya tiene el ACK. Si es un reintento con el mismo `clientMessageId`, no se difunde otra vez.

```json
{
  "id": 8,
  "conversacionId": 1,
  "seq": 4,
  "emisorId": 1,
  "clientMessageId": "19062f08-a32b-4ccb-83e9-76a5da1f2144",
  "contenido": "Hola, ¿cómo vas?",
  "creadoEn": "2026-12-10T15:30:45.123Z"
}
```

Es la misma forma del ACK, del historial y de `/api/sync`. El cliente inserta por `seq` y descarta el que ya tiene (`chat.js`); si `emisorId` es el propio, confirma la burbuja con ese `clientMessageId`.

#### `conversacion.actualizada` (Danny)

Se difunde después del commit, al canal personal de cada miembro activo. Si alguien fue retirado o salió, también le llega a él, para que su lista lo quite. Va con `toOthers()`: el socket que hizo el cambio (`X-Socket-ID`) no lo recibe, porque ya tiene la respuesta HTTP. Ese mismo aviso lo emite `conversaciones.js` en su pestaña con `realtime.emitir()`.

```json
{
  "conversacionId": 12,
  "motivo": "participantes_agregados",
  "usuarioIds": [7, 9]
}
```

| `motivo` | Cuándo | `usuarioIds` | Quiénes lo reciben |
|---|---|---|---|
| `creada` | `POST /api/conversaciones` (solo si el chat es nuevo) o `POST /api/grupos` | En un grupo, los miembros sin el creador. En un chat individual, `[]`. | Todos los miembros |
| `participantes_agregados` | `POST /api/grupos/{id}/participantes`, si entró alguien | Quienes entraron | Los miembros, incluidos los nuevos |
| `participante_retirado` | `DELETE /api/grupos/{id}/participantes` | `[id del retirado]` | Los miembros y el retirado |
| `participante_salio` | `POST /api/grupos/{id}/salir` | `[id de quien salió]` | Los miembros y quien salió |

No trae el estado del chat: el cliente recarga la lista (`lista-chats.js`), y `info-grupo.js` vuelve a pedir `GET /api/conversaciones/{id}` si ese grupo está abierto. Si el usuario ya no es miembro, se lo avisa y vuelve a `/chats`.

#### `cuenta.suspendida` (Danny)

Un administrador suspendió la cuenta (`POST /api/admin/usuarios/{id}/suspender`). Va al canal personal del usuario, a todos sus dispositivos, después del commit que suspende la cuenta y revoca sus tokens de refresco, y justo antes de que el servidor cierre sus WebSockets con `terminateUserConnections`.

```json
{
  "usuarioId": 7,
  "mensaje": "Un administrador suspendió tu cuenta."
}
```

`avisos.js` muestra el toast con `mensaje`, y `suspension.js`, 4 s después (para que se alcance a leer), borra la sesión y lleva a `/login`. Si el aviso no llega (por ejemplo, Reverb caído), el siguiente pedido a la API responde 401 y el cliente cierra la sesión igual.

## 4. Eventos del cliente (whispers)

Van de navegador a navegador por Reverb, sin pasar por Laravel ni guardarse. Reverb solo los acepta de miembros del canal (`accept_client_events_from: members`).

### `client-escribiendo` en `private-conversacion.{id}`

```json
{ "usuarioId": 4, "nombre": "Ana", "escribiendo": true }
```

- Se envía como máximo **uno cada 2 s**, aunque se escriba rápido.
- Si no llega otro en **5 s**, el receptor lo apaga solo (por si el emisor cerró la pestaña).
- Al enviar el mensaje se manda `"escribiendo": false` para apagarlo enseguida.

## 5. Presencia (`presence-en-linea`)

Cada miembro del canal tiene esta información:

```json
{ "id": 4, "nombre": "Ana Pérez", "nombreUsuario": "ana" }
```

Reverb avisa a los navegadores quién está (`here`), quién entra (`joining`) y quién sale (`leaving`). Un usuario con varias pestañas cuenta una sola vez.

Como Reverb no le avisa a Laravel, el comando `presencia:sincronizar` corre **cada 30 s** en el scheduler. Pregunta a Reverb quién está en el canal y guarda la diferencia en una transacción: `sesiones_ws`, `users.ultima_conexion` y los eventos `ws.conectado` y `ws.desconectado` en la bitácora. Si Reverb no responde no cambia nada, para no marcar a todos como desconectados por una falla de red.

## 6. Avisos locales de `realtime.js`

No vienen del servidor: los genera el cliente para el resto de la interfaz.

| Tipo | Payload | Cuándo |
|---|---|---|
| `conexion.restablecida` | `{}` | Volvió la conexión después de perderse |
| `conexion.error` | `{ codigo, mensaje }` | Reverb respondió un error del protocolo, por ejemplo 4301 |
| `presencia.lista` | `{ usuarioIds }` | Lista completa de conectados al unirse al canal |
| `presencia.conectado` | `{ usuarioId }` | Alguien se conectó |
| `presencia.desconectado` | `{ usuarioId, ultimaConexion }` | Alguien cerró su última pestaña |
| `mensajes.sincronizados` | `{ mensajes }` | Llegaron los pendientes de `GET /api/sync` |

## 7. Conexión, errores y seguridad

**Reconexión (RNF-07, falacia 1.1.4 "la red es confiable").** Si el socket se cae, `realtime.js` corta el reintento propio de pusher-js y reintenta a los **1, 2, 4, 8, 16 y como máximo 30 s**. Al conectar vuelve a 1 s. Mientras tanto se ve el banner limón "Reconectando en N s…". Al volver se emite `conexion.restablecida` y `sincronizacion.js` pide lo que faltó a `GET /api/sync`.

**Heartbeat.** Reverb envía un ping cada 30 s (`ping_interval`). Si no hay respuesta, la conexión se da por perdida y empieza la reconexión.

**Límite de envío (RNF-05).** Reverb acepta 20 mensajes por segundo por conexión. Al pasarse responde el error **4301** sin cerrar la conexión (`terminate_on_limit: false`), y el cliente muestra un aviso.

**Token vencido (RNF-04).** Un socket abierto no vuelve a enviar el JWT. Por eso, al identificarse, se anota en `sesiones_ws.token_expira_en` hasta cuándo vale, y `realtime.js` se vuelve a identificar cuando `api.js` renueva el token. El comando `conexiones:cerrar-vencidas` corre cada 30 s y cierra con `terminateUserConnections` los sockets de quien no renovó: se cierran **a los 60 s o menos** de vencer. Reverb los cierra con su propio código, no con 1008; lo que se garantiza es el tiempo. Cada cierre queda en la bitácora como `ws.token_vencido`.

**TLS (RNF-05).** Con Caddy, la app está en `https://localhost` y el socket en `wss://localhost/app/{key}`, solo con TLS 1.2 y 1.3. La API HTTP de Reverb (`/apps/...`) no se expone fuera de Docker.
