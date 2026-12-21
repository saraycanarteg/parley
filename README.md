# Parley

App web de mensajería en tiempo real para la materia **Aplicaciones Distribuidas** (ESPE, NRC 36882).

Equipo: Saray Cañarte, Domínica Villagómez, Danny Ayuquina y Jeancarlo Santi.

## Stack

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.4 + Laravel 13 |
| WebSocket | Laravel Reverb (protocolo Pusher) |
| Base de datos | PostgreSQL 17 |
| Frontend | Blade + Tailwind CSS 4 + JavaScript sin framework |
| Entorno | Docker Compose, un contenedor por servicio |

## Levantar el proyecto

Solo se necesita Docker Desktop. PHP, Composer y Node corren dentro de los contenedores.

```bash
git clone https://github.com/saraycanarteg/parley.git
cd parley
cp .env.example .env

docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
# Generar la clave de los JWT y pegarla en JWT_SECRET dentro de .env
docker compose run --rm app php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
docker compose up -d
docker compose exec app php artisan migrate --seed
# Publica las fotos de perfil en /storage (se hace una sola vez)
docker compose exec app php artisan storage:link
```

| Servicio | URL |
| --- | --- |
| App | http://localhost:8000 |
| App con HTTPS y WSS (Caddy, TLS 1.2+) | https://localhost |
| Reverb (WebSocket) | ws://localhost:8080 |
| Vite (recarga en caliente) | http://localhost:5173 |
| PostgreSQL (desde el host) | `localhost:5433`, usuario `parley`, clave `secret` |

El certificado de https://localhost lo firma una CA local de Caddy, así que el navegador avisa la primera vez. Para que confíe en él, se instala esa CA una vez:

```bash
docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt ./caddy-ca.crt
# Chrome: Configuración → Privacidad y seguridad → Seguridad → Administrar certificados → Autoridades → Importar caddy-ca.crt
```

Usuarios de prueba (clave `Parley123`): `saray@parley.test` (administradora), `dome@parley.test`, `danny@parley.test` y `jeancarlo@parley.test`. Vienen con un chat individual (Saray y Dome) y el grupo "Equipo Distribuidas".

Para publicarlo en internet con el plan gratis de Render, ver [docs/despliegue-render.md](docs/despliegue-render.md).

Comandos útiles:

```bash
docker compose exec app php artisan migrate:fresh --seed   # reinicia la base con datos de prueba
docker compose exec app php artisan test                   # pruebas
docker compose logs -f reverb                              # eventos del WebSocket
```

## Estructura en capas (RNF-10)

Controlador REST → Servicio → Repositorio. Los controladores nunca usan Eloquent directamente.

| Carpeta | Qué va ahí |
| --- | --- |
| `app/Contracts` | Interfaces de servicios y repositorios |
| `app/Services` | Lógica de negocio (transacciones, reglas) |
| `app/Repositories` | Consultas a la base de datos con Eloquent |
| `app/Http/Controllers/Api` | Controladores REST: validan, llaman al servicio y responden |
| `routes/api/*.php` | Un archivo de rutas por módulo; solo lo edita su dueño |

Cada interfaz se enlaza con su implementación en `AppServiceProvider::$bindings`, en el bloque de cada uno. El chequeo de salud (`GET /api/salud`) es el ejemplo completo: `VerificadorSalud` → `SaludService` → `SaludController`, con su prueba unitaria y de integración.

## Diseño

Todo sale de la guía de estilo del equipo y vive en el `@theme` de `resources/css/app.css`. La paleta por defecto de Tailwind está desactivada: solo existen estos colores.

| Clase | Color | Uso |
| --- | --- | --- |
| `tinta` | #111111 | Texto, botón primario, iconos |
| `crema` | #F7F3EF | Fondo de todas las pantallas |
| `limon` | #FFE59A | Burbuja propia, círculo de la flecha, banner de reconexión |
| `rosa` | #FFB5C1 | No leídos, errores |
| `menta` | #B7E1D1 | En línea, leído, éxito |
| `cielo` | #A9D3FF | Información, chips de grupo |
| `papel` / `gris` / `borde` | #FFFFFF / #6E6A66 / #E7E1DA | Tarjetas, texto secundario, bordes |

Texto: `text-titulo-grande`, `text-titulo`, `text-subtitulo`, `text-cuerpo`, `text-pequeno` y la utilidad `etiqueta` (mayúsculas espaciadas). Radios: `rounded-tarjeta` (24 px), `rounded-burbuja` (20 px), `rounded-icono` (14 px) y `rounded-campo` (12 px). La fuente es M PLUS Rounded 1c.

Cada pantalla extiende `layouts/app.blade.php` (`@extends('layouts.app')`, `@section('titulo')`, `@section('contenido')`, `@push('scripts')`).

## Pruebas y calidad

Las pruebas usan la base `parley_test` de PostgreSQL (se crea sola al levantar `db` por primera vez).

```bash
docker compose exec app php artisan test                 # pruebas
docker compose exec app composer test:cobertura          # pruebas + cobertura en coverage/
```

SonarQube (opcional, necesita unos 2 GB de RAM libres):

```bash
docker compose --profile calidad up -d sonarqube         # http://localhost:9000 (admin / admin la primera vez)
# Crear el proyecto "parley" y un token en la interfaz, luego:
SONAR_TOKEN=<token> docker compose --profile calidad run --rm sonar-scanner
```

## Ramas

- `main`: solo entregas.
- `develop`: integración diaria. Todos los PR van aquí.
- `feat/<nombre>-<tema>`: una rama por tarea, por ejemplo `feat/saray-envio-mensajes`.

Los PR se fusionan con *merge commit* (nunca *squash*) para que cada commit cuente.
