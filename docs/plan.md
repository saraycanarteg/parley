# Plan de trabajo — Parley

Aplicaciones Distribuidas · NRC 36882 · ESPE
Equipo: Saray Cañarte, Domínica Villagómez (Dome), Danny Ayuquina y Jeancarlo Santi.
**Entrega: viernes 11 de diciembre de 2026.**

> Actualizado el sábado 12 de diciembre. Cada uno marca sus casillas (`- [x]`) en el mismo PR donde entrega la tarea. La tabla de estado la actualiza Saray en cada corte de las 21:00.

Parley es una app web de mensajería en tiempo real que cubre RF-01 a RF-09 y RNF-01 a RNF-10. Solo usa contenidos de las Unidades 1 y 2 del sílabo. Cada integrante hace **14 commits** (56 en total).

## 1. Estado del equipo

| Integrante | Módulo | Commits del plan | Situación |
|---|---|---|---|
| Saray | Base del proyecto, mensajes e historial | 14 de 14 | La base está en `develop` (PR #1). Los 8 de mensajes van en el PR de `feat/saray-mensajes`, que espera la revisión de Jeancarlo. Revisó los PR de Dome (#3, #4, #8 y #9): están fusionados y `develop` pasa todas las pruebas. |
| Dome | Identidad y cuentas | 14 de 14 | Todo en `develop` (PR #3, #4, #8 y #9). |
| Danny | Conversaciones, acceso y administración | 14 de 14 | PR #11 (lunes y martes, con las correcciones de la revisión), #12 (miércoles y jueves) y #13 (pruebas y OpenAPI), uno encima del otro: el #12 y el #13 pasan a `develop` cuando se fusione el anterior. Con el #11 se destraban el tiempo real y la demo. |
| Jeancarlo | Tiempo real, presencia y estados | 14 de 14 | 13 en `develop` (PR #2, #5 y #6). Las pruebas de carga están en el PR #7, que espera la revisión de Danny. |

**Total: 56 de 56 commits.**

### Bloqueos al sábado 12

- [x] **Danny: autorización de `usuario.{id}` y `conversacion.{id}` en `routes/channels.php`.** Sin ella Reverb rechaza (403) la suscripción al canal personal, así que no llega ningún evento: ni `mensaje.nuevo` ni `mensaje.estado`, ni "escribiendo…". Los mensajes se guardan y se ven al abrir el chat o al recargar, pero no en tiempo real. Resuelto en el PR #11.
- [x] **Danny: crear chats y grupos.** Sin `POST /api/conversaciones` y `POST /api/grupos` solo existen los dos chats del seeder. Resuelto en el PR #11.
- [x] **Danny: manejador de errores.** Los errores todavía salen con el formato de Laravel (`message`), no con `{codigo, mensaje, timestamp, traceId}`, y con `APP_DEBUG=true` muestran el stack trace. Resuelto en el PR #11.
- [x] **Danny:** revisar el PR #7 de Jeancarlo. Si no responde, lo puede revisar otro integrante (sección 2). Lo fusionó Dome.
- [ ] **Todos:** el `.env` local necesita `JWT_SECRET` (`openssl rand -hex 32`); sin él el login responde 500.

## 2. Quién revisa los PR de quién

| Autor del PR | Lo revisa, aprueba y fusiona |
|---|---|
| Saray | Jeancarlo |
| Dome | Saray |
| Danny | Dome |
| Jeancarlo | Danny |

- Los PR van siempre hacia `develop`. Nadie hace push directo a `develop` ni a `main`.
- Se fusiona con **Create a merge commit**. *Squash and merge* está desactivado en el repo, porque junta los commits en uno y GitHub dejaría de contarlos.
- Cada uno abre o actualiza su PR a las 21:00, y el revisor lo fusiona antes de dormir.
- Si el revisor no responde en 2 horas, lo puede revisar cualquier otro integrante.
- El revisor comprueba que pasen `php artisan test` y `vendor/bin/pint --test`, y que el commit cumpla la lista de "commit terminado" (sección 8).
- `main` está protegida: solo recibe el PR final desde `develop` el viernes 11, con una aprobación.
- El jueves 10, cada uno revisa las pantallas de la misma persona contra la guía de estilo.

## 3. Quién espera a quién

Estas entregas desbloquean a otros, así que tienen hora fija.

| Entrega | Dueño | Para cuándo | Quién la necesita |
|---|---|---|---|
| Guard `jwt` | Dome | Lunes 7, 21:00 | Todos los endpoints con usuario (Saray, Danny y Jeancarlo) y la autorización de canales |
| `api.js` (cliente con token Bearer) | Dome | Lunes 7, 21:00 | Todas las pantallas que llaman a la API |
| Manejador de errores y `ApiException` | Danny | Lunes 7, 21:00 | Todos: los errores salen con `{codigo, mensaje, timestamp, traceId}` |
| Conversación individual | Danny | Lunes 7, 21:00 | El chat 1 a 1 del corte 1 |
| `EventoTiempoReal` (clase base de eventos) | Jeancarlo | Lunes 7, 21:00 | `MensajeNuevo` (Saray), `conversacion.actualizada` y `cuenta.suspendida` (Danny) |
| `realtime.js` con `realtime.on(tipo, fn)` | Jeancarlo | Lunes 7, 21:00 | Panel y lista de chats (Saray) y avisos (Danny) |
| Repositorio de mensajes | Saray | Lunes 7, 21:00 | `GET /api/sync` (Jeancarlo, miércoles) |
| Búsqueda de usuarios `GET /api/usuarios?q=` | Dome | Martes 8 | Modal de nuevo chat y grupo (Danny) |
| `ConversacionPolicy` | Danny | Martes 8 | El 403 en mensajes (Saray), en estados (Jeancarlo) y en canales |
| `RegistroEventos` (bitácora) | Danny | Martes 8 | Login (Dome), conexiones WebSocket (Jeancarlo) y accesos denegados |
| Panel de chat | Saray | Martes 8 | Ticks y "escribiendo…" (Jeancarlo, jueves) |

### Cómo avanzar sin quedarse bloqueado

- **Primero servicios y repositorios.** No dependen de nadie: las tablas, los modelos y las factories ya están en la base.
- **Pruebas sin esperar el guard de Dome.** Mientras el guard `jwt` no esté en `develop`, la prueba define uno temporal y usa `actingAs`. Cuando llegue el de Dome, se borra la línea de `config`:

  ```php
  config(['auth.guards.jwt' => ['driver' => 'session', 'provider' => 'users']]);
  $this->actingAs($usuario, 'jwt')->postJson('/api/...', [...]);
  ```

- **Pantallas.** Se maquetan con los componentes de `/estilo` y se conectan a la API cuando llegue `api.js`.
- **Eventos.** Si `EventoTiempoReal` todavía no está, el servicio se deja listo y el evento se agrega cuando llegue. Nadie crea su propia clase base.
- Si alguien se atrasa más de medio día, otro integrante trabaja en pareja con esa persona. Los commits los sigue haciendo el dueño del módulo.

## 4. Tareas por persona

### Saray: base del proyecto, mensajes e historial

Requisitos: base compartida, sistema de diseño, RF-06, RF-08, RNF-06 y RNF-03.
Endpoints, en `routes/api/mensajes.php`: `POST /api/conversaciones/{id}/mensajes`, `GET /api/conversaciones`, `GET /api/conversaciones/{id}/mensajes?antesDeSeq=` y `GET /api/mensajes/buscar?q=`.
Además revisa los PR de Dome, integra en cada corte y mantiene la tabla de estado de este plan. El miércoles y el jueves tiene menos commits para tener tiempo de revisar e integrar.

**Domingo 6: la base**

- [x] `chore: proyecto base Laravel 13 con Reverb, PostgreSQL y Docker Compose` (ya en `develop`)
- [x] `chore(rt): configuración de Reverb para la mensajería` (PR #1)
- [x] `chore(core): estructura en capas, rutas por módulo y calidad` (PR #1)
- [x] `feat(db): migraciones, modelos y datos de prueba de todo el esquema` (PR #1)
- [x] `feat(ui): tema de Tailwind con la guía de estilo y layout base` (PR #1)
- [x] `feat(ui): componentes base y página de estilo` (PR #1). Además de los 11 del plan, trae `x-icono` con 28 iconos de Lucide.

Commits extra, que no cuentan entre los 14: `fix(dev)` para que Docker no modifique `package-lock.json`, y este plan.

**Lunes 7**

- [x] `feat(msg): enviar mensaje en una transacción ACID`: `lockForUpdate` sobre la conversación, `seq + 1`, y actualización del último mensaje y de los no leídos. Es idempotente por `clientMessageId`. Si la base de datos no responde, devuelve 503 y no guarda nada.
- [x] `feat(msg): ACK, difusión y límites del mensaje`: 201 con id, seq y timestamp después del commit; `MensajeNuevo` con `toOthers()`; máximo 2 000 caracteres y 20 mensajes por segundo por `X-Socket-ID`.

**Martes 8**

- [x] `feat(ui): panel de chat con burbujas, compositor y envío optimista`: la burbuja pasa de "enviando" a confirmada con el ACK, y los mensajes se insertan por seq sin duplicados.
- [x] `feat(msg): lista de conversaciones con vista previa y no leídos`: la API usa una sola consulta (sin N+1) y la barra lateral se reordena en tiempo real.

**Miércoles 9**

- [x] `feat(msg): historial paginado y carga de mensajes anteriores`: parámetro `antesDeSeq`, páginas de 50 y separadores de fecha.

**Jueves 10**

- [x] `feat(msg): búsqueda de mensajes por palabra clave`: índice GIN sobre `to_tsvector('spanish', contenido)` en una migración nueva, y buscador con los resultados resaltados.

**Viernes 11**

- [x] `test(msg): pruebas de transacción, fallo simulado, orden y duplicados`: cobertura de 70 % o más en `MensajeService` (quedó en 100 %).
- [x] `docs(api): OpenAPI de mensajes, historial y búsqueda`

### Dome: identidad y cuentas

Requisitos: RF-01, RF-02, RNF-04 y RNF-05 (contraseñas y bloqueo).
Endpoints, en `routes/api/auth.php`: `POST /api/auth/registro`, `POST /api/auth/login`, `POST /api/auth/refresh`, `POST /api/auth/logout`, `GET /api/auth/google/redirect`, `GET /api/auth/google/callback`, `GET` y `PUT /api/perfil`, `POST /api/perfil/foto` y `GET /api/usuarios?q=`.
**Ya está en la base:** las tablas `users` (con `google_id`, `foto_url`, `mensaje_estado`, `rol` y `suspendido_en`), `refresh_tokens` e `intentos_login`, con sus modelos. No hay que crearlas.

**Hoy o el lunes temprano**

- [x] Crear las credenciales OAuth en Google Cloud Console (no es un commit).

**Lunes 7.** El guard `jwt` y `api.js` desbloquean a todo el equipo: tienen que estar en `develop` a las 21:00.

- [x] `feat(auth): servicio JWT HS256 con firebase/php-jwt`: `JwtService` con la interfaz `EmisorTokens` y los claims `sub`, `rol` y `exp` (15 min).
- [x] `feat(auth): guard jwt que valida firma y expiración`: `Auth::viaRequest('jwt', …)`. Si el token es inválido responde 401 con la respuesta estándar. Avisar al grupo apenas esté en `develop`.
- [x] `feat(auth): registro con política de contraseña y bcrypt`: mínimo 8 caracteres, una mayúscula y un número. Responde 201, o 409 si el usuario o el correo ya existen.
- [x] `feat(ui): cliente api.js con token Bearer`: `api.get`, `api.post` y `api.put`, y lectura de la respuesta de error estándar. Lo usan todos.

**Martes 8**

- [x] `feat(auth): login con correo y emisión de tokens`: token de acceso y de refresco (el de refresco se guarda con hash SHA-256). Rechaza las cuentas suspendidas.
- [x] `feat(usuarios): búsqueda por nombre de usuario o correo`: `GET /api/usuarios?q=` con máximo 20 resultados. La usa el modal de Danny.
- [x] `feat(ui): pantallas de inicio de sesión y registro`: con la mascota, el título en Bold y la validación de la contraseña mientras se escribe. La portada ya enlaza a `/login` y `/registro`.

**Miércoles 9**

- [x] `feat(auth): renovación de token y cierre de sesión`: el refresco cambia en cada uso y el logout lo revoca. `api.js` renueva solo ante un 401, repite la petición y avisa del token nuevo a `realtime.js`.
- [x] `feat(auth): bloqueo de 15 min tras 5 intentos fallidos en 10 min`: usa la tabla `intentos_login` y registra `login.exitoso` y `login.fallido` en la bitácora de Danny.
- [x] `feat(auth): inicio de sesión con Google (OAuth 2.0)`: Socialite en modo `stateless()`. Crea o vincula la cuenta; incluye el botón del login y la página de retorno.

**Jueves 10**

- [x] `feat(perfil): ver y editar perfil con foto y mensaje de estado`: foto de 2 MB como máximo, guardada con `storage:link`.
- [x] `feat(ui): pantalla de perfil y buscador de usuarios`

**Viernes 11**

- [x] `test(auth): pruebas de JwtService, AuthService y del bloqueo`: cobertura de 70 % o más.
- [x] `docs(api): OpenAPI de autenticación, perfil y usuarios`

### Danny: conversaciones, acceso y administración

Requisitos: RF-03, RF-05, RF-09 y RNF-08.
Endpoints, en `routes/api/conversaciones.php` y `routes/api/admin.php`: `POST /api/conversaciones` (individual), `POST /api/grupos`, `GET /api/conversaciones/{id}`, `POST` y `DELETE /api/grupos/{id}/participantes`, `POST /api/grupos/{id}/salir`, `GET /api/admin/usuarios`, `POST /api/admin/usuarios/{id}/suspender`, `POST /api/admin/usuarios/{id}/reactivar` y `GET /api/admin/eventos`.
**Ya está en la base:** las tablas `conversaciones` (con `clave_individual` única, para que un chat 1 a 1 no se duplique), `participantes` y `eventos_sistema`; `Conversacion::claveIndividual($a, $b)`; las factories `individual()` y `grupo()`, y los enums `RolUsuario`, `TipoConversacion` y `NivelEvento`.

**Lunes 7.** El manejador de errores desbloquea a todo el equipo: tiene que estar en `develop` a las 21:00.

- [x] `feat(core): manejador central de excepciones y traceId` (PR #11): respuesta `{codigo, mensaje, timestamp, traceId}` en `bootstrap/app.php`, con una excepción base `ApiException` y sin stack trace aunque `APP_DEBUG` sea `true`. El middleware `AsignarTraceId` agrega la cabecera `X-Trace-Id` y el canal de log `parley`.
- [x] `feat(conv): conversación individual sin duplicados` (PR #11): interfaces `ConversacionRepositorio` y `ConversacionService`. Si el chat ya existe devuelve el mismo (200); si no, lo crea (201).
- [x] `feat(conv): crear grupo y participantes en una sola transacción` (PR #11): nombre obligatorio y 3 o más participantes. Incluye una prueba con fallo simulado (RNF-06).

**Martes 8**

- [x] `feat(acceso): política de participante y autorización de canales` (PR #11): `ConversacionPolicy` y `routes/channels.php` para `usuario.{id}` y `conversacion.{id}`. Responde 403 a quien no participa.
- [x] `feat(bitacora): servicio RegistroEventos` (PR #11): guarda en `eventos_sistema` y en el log. Los demás lo llaman desde el miércoles.
- [x] `feat(ui): modal de nuevo chat y nuevo grupo` (PR #11): usa el buscador de usuarios de Dome y muestra un chip cielo por participante (`x-modal` y `x-chip` ya existen).

**Miércoles 9**

- [x] `feat(acceso): rol ADMINISTRADOR y registro de accesos denegados` (PR #12): middleware `rol:ADMINISTRADOR`.
- [x] `feat(conv): agregar, retirar y abandonar grupo con aviso en tiempo real` (PR #12): solo el creador agrega o retira. Difunde `conversacion.actualizada` a los miembros.
- [x] `feat(ui): panel de información del grupo` (PR #12)

**Jueves 10**

- [x] `feat(admin): suspender y reactivar cuentas y cerrar sus WebSockets` (PR #12): revoca los tokens de refresco, difunde `cuenta.suspendida` y llama a `terminateUserConnections` de Reverb.
- [x] `feat(bitacora): consulta con filtros por fecha, nivel, usuario y tipo` (PR #12): paginada y solo para administradores.
- [x] `feat(ui): panel de administración de usuarios y bitácora` (PR #12): interruptor para suspender y lista con punto de color por nivel.

**Viernes 11**

- [x] `test(conv): pruebas de conversaciones, grupos, política y manejador de errores` (PR #13): cobertura de 70 % o más y sin problemas críticos en SonarQube.
- [x] `docs(api): OpenAPI de conversaciones, grupos y administración` (PR #13)

### Jeancarlo: tiempo real, presencia y estados

Requisitos: RF-04, RF-07, RNF-07, RNF-09, RNF-05 (TLS), RNF-01 y RNF-02.
Endpoints: `POST /api/broadcasting/auth` y `POST /api/broadcasting/user-auth` (los registra `withBroadcasting`), y en `routes/api/tiempo-real.php`: `POST /api/conversaciones/{id}/entregado`, `POST /api/conversaciones/{id}/leido` y `GET /api/sync`.
**Ya está en la base:** Reverb configurado en `config/reverb.php` y corriendo en Docker, el scheduler, la tabla `sesiones_ws`, los cursores `entregado_hasta_seq` y `leido_hasta_seq` en `participantes`, y `resources/js/echo.js` (lo dejó el instalador de Reverb; se reemplaza por `realtime.js`).

**Estado de un mensaje.** Cada participante tiene dos cursores: `entregado_hasta_seq` y `leido_hasta_seq`. Un mensaje propio está leído cuando todos los demás tienen `leido_hasta_seq` mayor o igual a su seq. Con el otro cursor se calcula "entregado"; si no, queda como "enviado". Así no se guarda una fila por mensaje y por lector.

**Lunes 7.** `EventoTiempoReal` y `realtime.js` tienen que estar en `develop` a las 21:00.

- [x] `feat(rt): clase base de eventos con esquema versionado`: `EventoTiempoReal` genera `{v, type, id, timestamp, payload}` y usa `ShouldBroadcastNow`.
- [x] `feat(rt): autorización de canales y de usuario con el guard jwt`: `withBroadcasting` con prefijo `api` y middleware `auth:jwt`, y `Broadcast::resolveAuthenticatedUserUsing` para que el cliente se identifique en la conexión.
- [x] `feat(rt): cliente realtime.js con Echo`: conecta con el JWT en la autorización, se suscribe al canal personal y ofrece `realtime.on(tipo, fn)` para que los demás escuchen eventos.

**Martes 8**

- [x] `feat(rt): reconexión con espera exponencial y banner de conexión`: 1, 2, 4, 8, 16 y como máximo 30 s, y vuelve a 1 s al conectar. Banner limón con "Reconectando en 4 s…".
- [x] `feat(rt): presencia, última conexión y registro de sesiones`: canal `presence-en-linea` y tabla `sesiones_ws` con upsert atómico. El comando `presencia:sincronizar` corre cada 30 s en el scheduler: compara con los usuarios que Reverb tiene en el canal, guarda `ultima_conexion` y registra `ws.conectado` y `ws.desconectado`.
- [x] `feat(ui): avatar con punto de presencia y última conexión`: punto menta y "últ. vez hace 5 min". `x-avatar` ya trae el punto (`:en-linea="true"`, marcado con `data-presencia`).

**Miércoles 9**

- [x] `feat(rt): sincronización de pendientes al reconectar`: `GET /api/sync` recibe el último seq de cada conversación y devuelve hasta 500 mensajes en orden. Usa el repositorio de mensajes de Saray.
- [x] `feat(estados): eventos entregado y leído con cursores por participante`: los endpoints reciben `hastaSeq`; marcar como leído deja `no_leidos` en 0. Se difunde `mensaje.estado`.
- [x] `feat(estados): aviso de "escribiendo…" con whisper`: `client-escribiendo` en `private-conversacion.{id}`, como máximo uno cada 2 s, y se apaga a los 5 s.

**Jueves 10**

- [x] `feat(ui): ticks de estado, "escribiendo…" y avisos de error`: ticks gris que pasan a menta al leerse, tres puntos animados, y toasts para el límite de envío (4301), el mensaje demasiado largo, la falta de conexión y la cuenta suspendida.
- [x] `feat(rt): cierre de conexiones con token vencido`: un comando programado cada 30 s cierra con `terminateUserConnections` las sesiones cuyo JWT venció y no se renovó, así que se cierran en 60 s o menos (RNF-04).
- [x] `chore(seguridad): HTTPS y WSS con Caddy y TLS 1.2+`: servicio `caddy` con `tls internal`. Redirige 80 a 443, envía `/app/*` a Reverb y el resto a `app`.

**Viernes 11**

- [x] `test(rt): pruebas de estados, sincronización, sesiones y carga`: 1 000 conexiones y desconexiones simultáneas, un JSON malformado que no cierra la conexión, y un script en `tests/carga/` con 500 conexiones, 100 mensajes por segundo, 10 000 mensajes para medir la API y un corte de red de 2 min. Resultados en `docs/pruebas-carga.md`.
- [x] `docs(api): OpenAPI de estados y sincronización, y catálogo de eventos WebSocket`: el catálogo va en `docs/eventos-ws.md`.

## 5. Cronograma y cortes

| Cuándo | Qué tiene que pasar |
|---|---|
| Domingo 6 | La base está en `develop` y todos la levantan en su máquina. |
| Lunes 7, 21:00 | Están en `develop` el guard `jwt`, `api.js`, el manejador de errores, `EventoTiempoReal` y `realtime.js`. |
| **Martes 8, 21:00: corte 1** | En `develop`, dos usuarios se registran, inician sesión, crean un chat 1 a 1 y se escriben en tiempo real. |
| **Jueves 10, 21:00: corte 2** | Todo RF-01 a RF-09 está en `develop`. Desde ese momento solo entran commits `test`, `docs` y `fix`. |
| Viernes 11, mañana | Pruebas, cobertura, SonarQube, pruebas de carga y OpenAPI. |
| Viernes 11, tarde | PR de `develop` a `main`, ensayo de la demo y entrega. |

Si un corte falla, al día siguiente se arregla eso antes de seguir con lo nuevo.

Para el corte 1 hacen falta: el guard `jwt` y el login (Dome), la conversación individual y la política de acceso (Danny), `realtime.js` y la autorización de canales (Jeancarlo), y el envío con el panel de chat (Saray).

**Guion de la demo:** registro, login con Google, chat 1 a 1 con ticks, grupo, corte de red y reconexión, suspensión de un usuario por el administrador y bitácora.

**Rutina diaria**

- 9:00: reunión de 15 min (en persona o por WhatsApp): qué hice, qué haré y qué me bloquea.
- 21:00: cada uno abre o actualiza su PR hacia `develop`, y se revisan y fusionan antes de dormir.

## 6. Qué ya trae la base

Para no crear dos veces lo mismo:

- **Docker:** servicios `db` (PostgreSQL 17, puerto 5433 en tu máquina), `app` (http://localhost:8000), `reverb` (puerto 8080), `scheduler` y `vite` (puerto 5173). SonarQube va aparte, en el perfil `calidad`.
- **Esquema completo:** `users`, `refresh_tokens`, `intentos_login`, `conversaciones`, `participantes`, `mensajes`, `eventos_sistema` y `sesiones_ws`, con sus índices, restricciones únicas y CHECK. Para cambiar algo se crea una migración nueva.
- **Modelos, enums y factories.** `UserFactory` tiene los estados `administrador()` y `suspendido()`; `ConversacionFactory`, `individual($a, $b)` y `grupo(...$miembros)`.
- **Usuarios de prueba** (`php artisan migrate --seed`): `saray@parley.test` (administradora), `dome@parley.test`, `danny@parley.test` y `jeancarlo@parley.test`, todos con la clave `Parley123`. También crea un chat Saray–Dome y el grupo "Equipo Distribuidas".
- **Capas:** `app/Contracts` (interfaces), `app/Services` y `app/Repositories`. Cada uno enlaza sus interfaces en `AppServiceProvider::$bindings`, dentro de su bloque. `GET /api/salud` es el ejemplo completo: interfaz `VerificadorSalud`, `SaludService`, `SaludController` y sus pruebas.
- **Rutas:** un archivo por módulo en `routes/api/`, con un comentario de lo que va ahí. `routes/api.php` solo hace los `require`, y todas las rutas llevan el prefijo `/api`.
- **Diseño:** tema en `resources/css/app.css` (los colores por defecto de Tailwind están quitados: solo existen los de la guía), layout `layouts.app` y 12 componentes en `resources/views/components/`. Todo se ve en http://localhost:8000/estilo con su código. Las páginas usan `@extends('layouts.app')`, `@section('title', '…')` y `@section('contenido')`.
- **Pruebas y calidad:** PHPUnit sobre la base `parley_test`, `composer test:cobertura` y `sonar-project.properties`. Los comandos están en el README.

## 7. Archivos compartidos

Cada archivo compartido tiene un dueño, para evitar conflictos.

| Archivo | Dueño | Regla |
|---|---|---|
| `database/migrations` | Saray (esquema inicial) | Para cambiar algo se crea una migración nueva; nunca se edita una ya fusionada. |
| `bootstrap/app.php` | Saray | Danny (excepciones), Jeancarlo (broadcasting) y Dome (middleware) tocan solo su bloque. |
| `app/Providers/AppServiceProvider.php` | Saray | Cada uno enlaza sus interfaces solo en su bloque de `$bindings`. |
| `config/auth.php` | Dome | Guard `jwt`. |
| `config/reverb.php`, `docker-compose.yml` | Saray | Jeancarlo agrega el servicio `caddy` y el `Caddyfile`. |
| `routes/api.php` | Saray | Solo tiene un `require` por módulo; cada uno escribe en su archivo de `routes/api/`. |
| `routes/channels.php` | Danny y Jeancarlo | Danny: `usuario.{id}` y `conversacion.{id}`. Jeancarlo: `en-linea`. |
| `resources/css/app.css` | Saray | Solo se usan los colores de la guía; nadie inventa colores. |
| `resources/views/components/` | Saray (los base) | Cada uno agrega sus componentes en archivos propios. Para cambiar uno base, se avisa a Saray. |
| `resources/js/app.js` | Saray | Cada uno agrega solo su `import`. |
| `docs/openapi.yaml` | Todos | Un tag por módulo; cada uno edita solo sus rutas. |
| `docs/plan.md` | Todos | Cada uno marca solo sus casillas; Saray actualiza la tabla de estado. |

## 8. Reglas de Git y commits

Para que los 14 commits de cada uno cuenten en GitHub, cada commit tiene que ser propio y pequeño, y tiene que llegar a `main` sin squash.

- **Ramas:** `main` (solo entregas, protegida), `develop` (integración diaria y rama por defecto) y `feat/<nombre>-<tema>`, por ejemplo `feat/saray-envio-mensajes`. Cada rama sale de `develop` actualizado.
- **Formato:** Conventional Commits en español, con la forma `tipo(módulo): descripción en minúsculas`. Tipos: `feat`, `fix`, `test`, `docs`, `style`, `refactor`, `perf` y `chore`. Debajo del título va un cuerpo que explica qué cambia y por qué.
- **Tamaño:** una idea por commit, que compile y pase las pruebas. No se aceptan commits como "avances" o "cambios varios".
- **Autoría:** cada uno configura `git config user.email` con el correo de su cuenta de GitHub. Si no coincide, GitHub no cuenta los commits.
- **Commits extra:** los `fix` cuentan, pero no reemplazan los 14 del plan. Si alguien termina antes, hace `fix` o pruebas de su propio módulo, no tareas de otro.
- **Nunca se suben:** `.env`, `vendor/`, `node_modules/`, las credenciales de Google ni `JWT_SECRET`.

**Un commit está terminado cuando:**

- Pasan `php artisan test` y `vendor/bin/pint --test`.
- Respeta las capas (controlador, servicio y repositorio) y usa interfaces. Los controladores nunca usan Eloquent directamente.
- Los errores salen con la respuesta estándar `{codigo, mensaje, timestamp, traceId}`.
- Si es de interfaz, usa solo los colores del tema y los componentes base, y se ve bien en móvil.
- Si agrega un endpoint, queda documentado en `docs/openapi.yaml` a más tardar en el commit de documentación del viernes.

## 9. Arquitectura

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.4 + Laravel 13 |
| WebSocket | Laravel Reverb (protocolo Pusher) |
| Base de datos | PostgreSQL 17 |
| Entorno | Docker Compose: `app`, `reverb`, `db`, `scheduler` y `vite`; Jeancarlo agrega `caddy` para TLS |
| Frontend | Vistas Blade con Tailwind CSS 4 y JavaScript sin framework |
| Cliente WebSocket | laravel-echo + pusher-js |
| JWT | firebase/php-jwt (HS256) |
| OAuth 2.0 | laravel/socialite (Google) |
| Pruebas y calidad | PHPUnit (con PCOV) + SonarQube |

Las acciones (enviar, crear grupo, marcar como leído) van por HTTPS a Laravel. Laravel guarda en PostgreSQL y, después del commit, Reverb difunde el evento por WSS. Es el mismo patrón que el proyecto de subastas: `POST /pujar` y luego se difunde `PujaRealizada`.

```mermaid
flowchart LR
    N["Navegador<br/>Blade + Tailwind + JS"] -- "HTTPS: acciones" --> C["Caddy<br/>TLS"]
    C --> A["Laravel<br/>Controladores → Servicios → Repositorios"]
    A --> DB[("PostgreSQL")]
    A -- "después del commit" --> R["Reverb"]
    R -- "WSS: eventos" --> C
    C -- "WSS" --> N
```

El navegador nunca habla directo con la base de datos. Reverb solo envía los eventos que Laravel le pasa después de cada commit.

**Capas (RNF-10).** Controladores REST → Servicios → Repositorios. Cada servicio y repositorio tiene su interfaz en `app/Contracts` y se enlaza en `AppServiceProvider`.

**Canales de Reverb**

| Canal | Quién se suscribe | Para qué |
|---|---|---|
| `private-usuario.{id}` | Cada dispositivo del usuario | Mensajes nuevos, estados (entregado y leído), cambios en conversaciones y cuenta suspendida |
| `private-conversacion.{id}` | Quien tiene ese chat abierto | Aviso de "escribiendo…" con whisper (`client-escribiendo`) |
| `presence-en-linea` | Todos los usuarios conectados | En línea y desconectado |

Los canales se autorizan en `/api/broadcasting/auth` con el guard `jwt`: sin un JWT válido no hay suscripción (RF-04, RNF-04). Los eventos van al canal personal de cada participante, así que un usuario con varios dispositivos recibe todo en cada uno.

**Flujo de un mensaje (RF-06, RNF-06)**

1. El cliente genera un `clientMessageId` (UUID) y muestra la burbuja como "enviando".
2. Hace `POST /api/conversaciones/{id}/mensajes` con el JWT y la cabecera `X-Socket-ID`.
3. En una sola transacción: bloquea la conversación con `lockForUpdate`, asigna `seq = ultimo_seq + 1`, guarda el mensaje y actualiza el último mensaje y los no leídos.
4. Después del commit responde 201 con id, seq y timestamp. Ese es el ACK.
5. Difunde `mensaje.nuevo` a los demás participantes con `toOthers()`.
6. Si la base de datos no responde, devuelve 503 y no guarda nada (teorema CAP: se prioriza la consistencia).

**Formato de eventos (RNF-09).** Todos los eventos heredan de `EventoTiempoReal`, que fija `broadcastAs()` y `broadcastWith()`:

```json
{ "v": 1, "type": "mensaje.nuevo", "id": "<uuid>", "timestamp": "<ISO 8601>", "payload": { } }
```

**JWT (RF-02, RNF-04).** El token de acceso es HS256, se firma con una clave de 256 bits en `JWT_SECRET` y dura 15 minutos. El token de refresco es una cadena aleatoria que se guarda con hash en `refresh_tokens`. Dura 7 días, cambia en cada uso y se revoca al cerrar sesión.

**Reverb** (ya configurado en `config/reverb.php`). `ping_interval` 30, `max_message_size` 4096 y `rate_limiting` con 20 intentos por segundo y `terminate_on_limit` en `false`. Así Reverb responde con el error 4301 sin cerrar la conexión (RNF-05, RNF-07 y RNF-09).

## 10. Diseño

Todas las pantallas siguen la guía de estilo del equipo: fondo crema, tarjetas blancas muy redondeadas, colores pastel, botones tipo píldora negra con un círculo amarillo y una mascota con forma de mancha y dos ojos. **La referencia es http://localhost:8000/estilo**: ahí están la paleta, la tipografía y cada componente con su código para copiar.

**Paleta** (nombres de los colores en el tema de Tailwind)

| Color | Valor | Uso en la app |
|---|---|---|
| `tinta` | #111111 | Texto, botón primario, iconos y checkbox |
| `crema` | #F7F3EF | Fondo de todas las pantallas |
| `limon` | #FFE59A | Burbuja propia, círculo de la flecha en los botones y banner "Reconectando…" |
| `rosa` | #FFB5C1 | Contador de no leídos, errores y mensajes no enviados |
| `menta` | #B7E1D1 | En línea, leído, éxito e interruptor encendido |
| `cielo` | #A9D3FF | Información, chips de grupo y resultados de búsqueda |
| `papel` | #FFFFFF | Tarjetas |
| `gris` | #6E6A66 | Texto secundario (contraste 4,9:1 sobre crema) |
| `borde` | #E7E1DA | Bordes |

Los pasteles son siempre fondo y el texto encima va en tinta, así todo cumple el contraste AA.

**Tipografía:** M PLUS Rounded 1c (la más parecida a la de la guía con letras latinas).

| Estilo | Clase | Peso | Tamaño / interlineado | Uso |
|---|---|---|---|---|
| Título | `text-titulo` | Bold 700 | 32 / 44 px | Títulos de pantalla, como "Hola de nuevo." |
| Subtítulo | `text-subtitulo` | Medium 500 | 20 / 32 px | Nombre del chat y títulos de tarjeta |
| Texto | `text-cuerpo` | Regular 400 | 16 / 28 px | Mensajes y formularios |
| Pequeño | `text-pequeno` | Light 300 | 14 / 24 px | Horas, vistas previas y ayudas |
| Etiqueta | `etiqueta` | Medium 500, mayúsculas | 12 px | Encabezados de sección, como "CONVERSACIONES" |

**Componentes base:** `x-boton`, `x-campo`, `x-select`, `x-check`, `x-interruptor`, `x-chip`, `x-tarjeta`, `x-avatar`, `x-boton-icono`, `x-mascota`, `x-modal` y `x-icono`.

**Cómo se aplica en cada pantalla**

| Pantalla | Dueño | Aplicación de la guía |
|---|---|---|
| Inicio de sesión y registro | Dome | Título grande en Bold, mascota a la derecha sobre una mancha limón, tarjeta con los campos y botón primario. Borde ondulado al pie. |
| Perfil | Dome | Avatar de mancha grande, campos y chip con el mensaje de estado |
| Lista de chats | Saray | Tarjeta papel; cada chat con avatar de mancha, vista previa en Light y contador rosa |
| Chat | Saray | Burbuja propia limón y ajena papel, con radio de 20 px y una esquina de 6 px; compositor tipo píldora con botón primario |
| Presencia, ticks y "escribiendo…" | Jeancarlo | Punto menta; ticks gris que pasan a menta al leerse; "escribiendo…" con tres puntos animados |
| Banner y avisos | Jeancarlo | Banner limón arriba y toasts en tarjeta con un chip rosa |
| Nuevo chat, grupo e información | Danny | Modal en tarjeta de radio 24 y un chip cielo por participante |
| Administración y bitácora | Danny | Tarjetas, tabla limpia, interruptor para suspender y lista con punto de color: menta para info, limón para advertencia y rosa para error |

**Diseño adaptable.** Desde 1024 px: barra lateral de 360 px y chat. Debajo de 768 px: una vista a la vez, con botón para volver.

**Accesibilidad.** El texto va siempre en tinta o gris (contraste AA). El foco se ve con un anillo tinta, la lista de mensajes usa `aria-live="polite"`, Enter envía y Shift+Enter hace salto de línea, cada campo tiene su `<label>` y los ticks tienen una forma distinta además del color.

## 11. Trazabilidad con el sílabo

Cada tema de las Unidades 1 y 2 se aplica en al menos un requisito y tiene un responsable que lo explica en la defensa.

| Tema del sílabo | Dónde se aplica | Responsable |
|---|---|---|
| 1.1.4 Falacias de las aplicaciones distribuidas | Heartbeat, reconexión con espera exponencial y sincronización de pendientes (RNF-07) | Jeancarlo |
| 1.1.5 Teorema CAP | Se prioriza la consistencia: 503 si la base de datos no responde (RNF-06) | Saray |
| 1.2 Concurrencia e hilos | Modelo no bloqueante de Reverb, `lockForUpdate` para el seq y registro concurrente de sesiones (RNF-02) | Saray y Jeancarlo |
| 1.3 Sockets y protocolos de la capa de aplicación | REST con códigos HTTP correctos y WebSocket sobre TLS (RNF-05, RNF-09) | Jeancarlo, con todos |
| 1.4 WebSockets y tiempo real | Reverb, canales privados y de presencia, whisper y estados de mensaje (RF-04, RF-06, RF-07) | Jeancarlo y Saray |
| Serialización de datos en la red (actividad de la UC 1) | Esquema JSON versionado y límite de 4 KB (RNF-09) | Jeancarlo |
| 2.1.1 Principios SOLID | Interfaces en `app/Contracts`, inyección de dependencias y capas (RNF-10) | Todos |
| 2.1.2 Patrones de diseño | Repository y Service Layer (todos); Observer con eventos difundidos (Jeancarlo y Saray); Strategy para login con correo o Google (Dome); Policy para el acceso (Danny) | Todos |
| 2.1.3 Transacciones ACID | Mensaje y conversación en una transacción; grupo y participantes en otra (RNF-06) | Saray y Danny |
| 2.1.4 Excepciones en la capa de servicios | Manejador central y respuesta estándar (RNF-08) | Danny |
| 2.2 Observabilidad y logs | traceId, canal de log y bitácora consultable (RF-09) | Danny |
| 2.3.1 OAuth 2.0 | Inicio de sesión con Google (RF-02) | Dome |
| 2.3.2 JWT | Token de acceso HS256 y token de refresco (RF-02, RNF-04) | Dome |
| 2.3.3 Servicios de identidad | Google como proveedor de identidad y guard `jwt` en la API y en los canales | Dome y Jeancarlo |
| Intercambio de información mediante eventos (actividad de la UC 2) | `mensaje.nuevo`, `mensaje.estado` y `conversacion.actualizada` | Saray, Jeancarlo y Danny |
| Control de acceso y usuarios en red (actividad de la UC 2) | Roles, suspensión de cuentas y cierre de sus WebSockets (RF-03) | Danny |

## 12. Riesgos y plan B

El riesgo principal es de alcance, no técnico. RF-06 dice que el mensaje se envía "por el canal WebSocket", pero este plan lo envía por HTTP y lo recibe por WebSocket. Hay que confirmarlo con el profesor el lunes 7.

| Riesgo | Plan B | Responsable |
|---|---|---|
| El profesor exige que el envío sea por WebSocket (RF-06) | Explicar que el ACK después del commit solo es confiable con HTTP y una transacción, y que es el patrón de subastas. Si no lo acepta, ajustar la redacción de RF-06 a "el emisor envía por la API y los participantes reciben por WebSocket". | Saray |
| Reverb cierra las conexiones con su propio código, no con 1008 (RNF-04) | Documentarlo en `docs/eventos-ws.md`: la conexión sí se cierra en 60 s o menos, solo cambia el código. | Jeancarlo |
| Las credenciales de Google tardan o fallan | Crearlas el lunes en modo de prueba, con los correos del equipo como usuarios de prueba. | Dome |
| El navegador no confía en el certificado de Caddy | Instalar la CA local de Caddy o aceptar la advertencia una vez. Si falla, se hace la demo en HTTP y se muestra la configuración TLS aparte. | Jeancarlo |
| La laptop no aguanta 500 conexiones y además generar la carga | Correr el script de carga desde otra computadora en la misma red y reportar los resultados reales con las características del equipo. | Jeancarlo y Saray |
| Conflictos en archivos compartidos | Respetar la tabla de dueños, usar un archivo de rutas por módulo y fusionar todos los días. | Todos |
| Alguien se atrasa y el corte 1 falla | Trabajo en pareja. Si el jueves en la tarde algo falta, se prioriza en este orden: mensajería (RF-06, RF-08), seguridad y tiempo real (RF-02, RF-04), grupos y estados (RF-05, RF-07) y, al final, la bitácora (RF-09). | Todos |
| Que Docker se considere contenedorización (Unidad 3) | Ya se usa en clase como entorno de desarrollo; no hay orquestación ni varios nodos. | Saray |

## 13. Fuera de alcance (Unidad 3)

- Colas de mensajes y workers: se usa `QUEUE_CONNECTION=sync` y eventos con `ShouldBroadcastNow`, como en subastas.
- Balanceo de carga, varios nodos de app o de Reverb, o escalado con Redis.
- Clúster, Kubernetes, despliegue en la nube o serverless.
- RPC o gRPC.

Docker Compose tiene un solo contenedor por servicio, como se usa en clase. Caddy solo termina TLS hacia un único destino; no balancea carga.

También se recortó, para terminar el viernes: modo oscuro (la guía es solo clara), wireframes (la guía ya define cómo se ve todo), y las pruebas de carga y de rendimiento van en un solo script. Todos los RF y RNF se mantienen.
