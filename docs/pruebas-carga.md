# Pruebas de carga del tiempo real

Resultados de los scripts de `tests/carga/` (Jeancarlo). Todos son números medidos, no estimados. Se corrieron el jueves 10 de diciembre de 2026 en una sola máquina, con el cliente de carga y el servidor en la misma computadora. Por eso las latencias no incluyen la red real entre computadoras.

| Equipo | |
|---|---|
| Procesador | Intel Core i9-13900HX, 32 hilos |
| Memoria | 30 GB |
| Software | Docker 29.10.1, PHP 8.4.26, Laravel Reverb 1.14.0, PostgreSQL 17.11, Node 24.23.0 |
| Reverb | Un solo proceso, bucle de eventos `ev`, sin `--debug` |
| API | `php artisan serve` (un proceso, como en `docker-compose.yml`) |

## Resumen

| Prueba | Requisito | Resultado |
|---|---|---|
| 1. 1 000 conexiones y desconexiones simultáneas | RNF-01, RNF-02 | Pasa. Las 1 000 abren en 0,3 s y cierran en 35 ms; el servidor sigue aceptando. |
| 2. JSON malformado | RNF-04, RNF-09 | Pasa. 12 mensajes inválidos reciben `pusher:error` y la conexión sigue viva. |
| 3. 500 conexiones con 100 mensajes por segundo | RNF-01, RNF-03 | Pasa. 12 000 de 12 000 entregas, sin duplicados; latencia p95 de 4,1 ms. |
| 4. API con 10 000 mensajes | RNF-03, RNF-02 | Pasa. Los 10 000 llegan en orden en 20 páginas (0,65 s); 500 `leido` concurrentes dejan el cursor correcto. |
| 5. Corte de red de 2 min | RNF-07 | Pasa. Detecta el corte en 54 s, reintenta con 1, 2, 4, 8, 16 y 30 s, reconecta 20 s después de volver la red y recupera los 50 mensajes perdidos. |

Las pruebas encontraron dos fallas de configuración que tumbaban Reverb con cargas del requisito. Las dos ya están corregidas en `Dockerfile` y `docker-compose.yml`. Se explican al final.

## Cómo correrlas

Con el proyecto levantado (`docker compose up -d`). Los scripts usan el WebSocket que trae Node, así que no instalan nada. Corren dentro del contenedor `vite` para llegar a `reverb:8080` y `app:8000` por la red de Docker.

```bash
docker compose exec vite node tests/carga/1-conexiones-simultaneas.mjs 1000
docker compose exec vite node tests/carga/2-json-malformado.mjs
docker compose exec vite node tests/carga/3-difusion-500.mjs 500 100 60   # conexiones, mensajes/s, segundos
sh tests/carga/4-api.sh 10000
sh tests/carga/5-corte-red.sh 120                                          # segundos sin red
```

Las pruebas 4 y 5 crean dos usuarios `carga.*@parley.test`, una conversación y sus mensajes con `tests/carga/sembrar.php`, y los borran al terminar, aunque la prueba falle.

`pusher-minimo.mjs` es un cliente mínimo del protocolo de Pusher. pusher-js no funciona en Node sin dependencias extra. Firma las suscripciones con la misma clave que usa `/api/broadcasting/auth` y publica por la API HTTP de Reverb, que es el camino que usa Laravel al difundir. Envía el encabezado `Origin: http://localhost` porque Reverb solo acepta los orígenes de `REVERB_ALLOWED_ORIGINS` (si no, responde 4009).

## 1. Conexiones y desconexiones simultáneas

Abre todas las conexiones a la vez, espera el `pusher:connection_established` de cada una, las cierra todas a la vez y luego intenta una conexión nueva.

| Conexiones | Abiertas | Todas abiertas en | Por conexión p50 / p95 / máx | Todas cerradas en | Acepta otra después |
|---|---|---|---|---|---|
| 1 000 | 1 000 | 319 ms | 229 / 248 / 254 ms | 35 ms | Sí |

Los 1 000 `socket_id` son distintos. Con la configuración corregida también pasaron 2 000 y 3 000 conexiones. Con 5 000 conexiones Reverb agota los 128 MB de memoria que PHP le da por defecto, unos 25 KB por conexión. Ese es el techo actual de un solo proceso.

## 2. JSON malformado

Por una misma conexión se envían 12 mensajes inválidos: texto que no es JSON, cadena vacía, `null`, `[]`, `42`, un evento numérico, un objeto sin evento, una suscripción con datos que no son objeto, una suscripción con firma falsa, un whisper a un canal sin suscribirse, un evento inexistente y bytes de control.

| Enviados | Respuestas de error | Códigos | ¿Se cerró? | ¿Responde ping después? |
|---|---|---|---|---|
| 12 | 12 | 4200 (mensaje inválido), 4009 (sin autorización) | No | Sí |

Un mensaje de más de 4 096 bytes (`max_message_size`) sí cierra la conexión, con el código 1009 "Maximum message size exceeded". Es la regla del protocolo para un frame demasiado grande y es el límite de 4 KB de RNF-09, así que la prueba lo trata como resultado esperado.

## 3. Difusión con 500 conexiones y 100 mensajes por segundo

Cada conexión es un usuario suscrito a su `private-usuario.{id}`. Cada mensaje va a dos usuarios al azar, como un chat entre dos personas, con el sobre `{v, type, id, timestamp, payload}`. Se mide desde que se publica hasta que llega a cada socket.

| Conexiones | Ritmo | Duración | Mensajes | Entregas esperadas / recibidas | Duplicados | Errores al publicar |
|---|---|---|---|---|---|---|
| 500 | 100 por segundo | 60 s | 6 000 | 12 000 / 12 000 | 0 | 0 |

| Tiempo | mín | p50 | p95 | p99 | máx |
|---|---|---|---|---|---|
| Publicar (HTTP a Reverb) | 1,1 ms | 3,4 ms | 4,6 ms | 5,3 ms | 65,1 ms |
| Publicar → recibir en el socket | 0,9 ms | 3,0 ms | 4,1 ms | 4,7 ms | 65,1 ms |

## 4. API con 10 000 mensajes

No se mide el envío de mensajes porque `POST /api/conversaciones/{id}/mensajes` es de Saray y todavía no está en `develop`. Se siembran 10 000 mensajes en una conversación y se miden los endpoints de este módulo con datos reales.

**a) Un cliente que vuelve después de estar desconectado baja los 10 000 mensajes con `GET /api/sync`.**

| Páginas | Mensajes | En orden, sin huecos ni repetidos | Total | Por página p50 / p95 |
|---|---|---|---|---|
| 20 de 500 | 10 000 | Sí | 650 ms | 31,7 / 39,6 ms |

**b) 50 clientes piden su primera página de 500 mensajes a la vez.** No hay errores. Las 50 terminan en 1,58 s, con una latencia p50 de 800 ms y p95 de 1 517 ms.

**c) 500 `POST /leido` concurrentes, 50 a la vez, con `hastaSeq` al azar.** No hay errores. El cursor final es 9 998, el mayor `hastaSeq` enviado. El `UPDATE … GREATEST` no retrocede aunque las peticiones lleguen desordenadas. El ritmo es de 40 peticiones por segundo (p50 1 208 ms).

**El cuello de botella es el servidor de desarrollo, no el código.** `php artisan serve` atiende una petición a la vez, así que b) y c) hacen fila. Con 8 procesos (`PHP_CLI_SERVER_WORKERS=8` y `--no-reload`), probado en un contenedor aparte:

| | Un proceso | 8 procesos |
|---|---|---|
| 50 primeras páginas a la vez (total) | 1 580 ms | 580 ms |
| 500 `leido` concurrentes | 40 por segundo, p50 1 208 ms | 433 por segundo, p50 110 ms |
| Cursor final igual al mayor enviado | Sí | Sí, con escrituras de verdad en paralelo |

La segunda columna confirma que los cursores no tienen carreras cuando varios procesos escriben en la misma fila al mismo tiempo. Se recomienda que el servicio `app` use esos dos ajustes. Ese servicio es de la base, así que queda propuesto para Saray y no se cambió aquí.

## 5. Corte de red de 2 minutos

Un cliente conectado y suscrito a su canal pierde la red durante 120 s: `docker network disconnect` saca su contenedor de la red de Docker. A los 10 s del corte le llegan 50 mensajes nuevos (seq 101 a 150) que no puede recibir. Al volver la red tiene que reconectarse solo, pedir lo pendiente y seguir recibiendo eventos en vivo.

El cliente usa el mismo `resources/js/reconexion.js` del navegador. Lo conecta a un adaptador mínimo con la interfaz de pusher-js (`connection.bind`, `connect`, `disconnect`) que detecta la caída igual que pusher-js. Si en 30 s no llega nada, manda `pusher:ping`. Si en otros 30 s no llega el `pusher:pong`, da la conexión por perdida. Al reconectar hace lo mismo que `sincronizacion.js`: llama a `GET /api/sync` con el último seq que tenía.

| | Resultado |
|---|---|
| Tiempo sin red | 120 s |
| Detección del corte | A los 54,4 s, porque no llegó el pong |
| Esperas entre intentos | 1, 2, 4, 8, 16 y 30 s |
| Intentos fallidos durante el corte | 5 |
| Reconexión después de volver la red | 20,2 s |
| Mensajes recuperados con `/api/sync` | 50 de 50 (seq 101 a 150), en 36 ms |
| Primer evento en vivo después de reconectar | `mensaje.estado`, 556 ms después de reconectar |

Los 20 s de la reconexión vienen de la espera: cuando volvió la red, el cliente estaba en la pausa máxima de 30 s. Ese es el peor caso que permite la espera exponencial. En el navegador, si el sistema avisa que volvió la red (evento `online`), `reconexion.js` no termina la cuenta y reintenta de inmediato. Si el corte ocurre más adelante en la red (por ejemplo, en el router), el navegador no avisa y se espera como en esta prueba.

Un corte de menos de unos 60 s puede pasar sin que el cliente lo note: TCP retransmite y el socket sigue vivo. Lo que llegue por WebSocket durante el corte puede perderse; por eso la sincronización usa seq y no depende del socket.

## Fallas encontradas y corregidas

**1. Reverb se caía al pasar de unas 1 000 conexiones** ("Too many open files"). Cada conexión ocupa un descriptor de archivo. El contenedor tenía un límite de 1 024, y el bucle de eventos por defecto de ReactPHP (`stream_select`) tampoco pasa de 1 024 (`FD_SETSIZE`). Con 1 030 conexiones el proceso terminaba con código 255. La corrección tiene dos partes. En `docker-compose.yml`, `ulimits.nofile` del servicio `reverb` sube a 10 000. En el `Dockerfile` se instala la extensión `ev`, que ReactPHP usa sola cuando está disponible (`React\EventLoop\ExtEvLoop`). Así lo indica la documentación de Reverb para más de 1 000 conexiones.

**2. Con `--debug`, Reverb se quedaba sin memoria.** Ese modo pinta en consola cada frame y retiene memoria. Al cerrar 1 500 conexiones a la vez se agotaban los 128 MB. Con 500 conexiones y 100 mensajes por segundo se agotaron incluso 512 MB en menos de un minuto ("Allowed memory size exhausted"), y Reverb se caía en plena prueba: solo llegaron 4 278 de 6 000 entregas. Sin `--debug`, la misma prueba entrega 6 000 de 6 000. El servicio ahora arranca sin `--debug`. Para depurar a mano:

```bash
docker compose stop reverb
docker compose run --rm --service-ports reverb php artisan reverb:start --host=0.0.0.0 --debug
```

## Límites de estas pruebas

- Cliente y servidor comparten la misma computadora, así que no se mide la latencia de una red real.
- Las suscripciones se firman con la clave del servidor en vez de pasar por `/api/broadcasting/auth`. Se prueba Reverb, no la autorización, que ya tiene sus pruebas en `tests/Feature/AutorizacionCanalesTest.php`.
- Cuando exista el envío de mensajes de Saray, la prueba 3 puede publicar por `POST /api/conversaciones/{id}/mensajes` en lugar de la API de Reverb.
