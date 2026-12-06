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
docker compose up -d
docker compose exec app php artisan migrate --seed
```

| Servicio | URL |
| --- | --- |
| App | http://localhost:8000 |
| Reverb (WebSocket) | ws://localhost:8080 |
| Vite (recarga en caliente) | http://localhost:5173 |
| PostgreSQL (desde el host) | `localhost:5433`, usuario `parley`, clave `secret` |

Comandos útiles:

```bash
docker compose exec app php artisan migrate:fresh --seed   # reinicia la base con datos de prueba
docker compose exec app php artisan test                   # pruebas
docker compose logs -f reverb                              # eventos del WebSocket
```

## Ramas

- `main`: solo entregas.
- `develop`: integración diaria. Todos los PR van aquí.
- `feat/<nombre>-<tema>`: una rama por tarea, por ejemplo `feat/saray-envio-mensajes`.

Los PR se fusionan con *merge commit* (nunca *squash*) para que cada commit cuente.
