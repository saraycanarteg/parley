# Despliegue en Render (plan gratis)

Parley queda en tres piezas separadas, igual que en Docker Compose:

| Pieza en Render | Qué corre | Contenedor local equivalente |
| --- | --- | --- |
| `parley-app` (web, free) | Laravel: páginas y API REST | `app` |
| `parley-reverb` (web, free) | Reverb (WebSocket) y el scheduler | `reverb` + `scheduler` |
| `parley-db` (Postgres, free) | Base de datos | `db` |

La app le habla a Reverb por su dominio público (`https://…:443`), porque los servicios gratis de Render no reciben tráfico de la red privada. El navegador abre el WebSocket directo contra `parley-reverb`. Caddy y Vite no se usan: Render pone el HTTPS y los assets se compilan dentro de la imagen (`docker/render/Dockerfile`).

## Pasos

1. Entrar a [dashboard.render.com](https://dashboard.render.com) con la cuenta de GitHub (no pide tarjeta).
2. **New → Blueprint**, elegir el repositorio `parley` y la rama a desplegar. Render lee `render.yaml`.
3. Render pide dos valores. Los dominios todavía no existen, así que se ponen los esperados:
   - `REVERB_HOST` (en `parley-app`): `parley-reverb.onrender.com`
   - `REVERB_ALLOWED_ORIGINS` (en `parley-reverb`): `parley-app.onrender.com`
4. **Apply**. El primer build tarda unos minutos.
5. Revisar en cada servicio el dominio real que asignó Render (arriba, junto al nombre). Si alguno es distinto (por ejemplo `parley-reverb-x1y2.onrender.com`), corregir la variable en **Environment** y hacer **Manual Deploy → Clear build cache & deploy** en `parley-app`, porque el dominio de Reverb se fija al compilar el JavaScript.
6. Abrir `https://parley-app.onrender.com`.

Con `SEMBRAR_DATOS=true`, el primer arranque crea los usuarios de prueba del README si la base está vacía.

### Google (opcional)

En **Environment** de `parley-app` agregar `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` y `GOOGLE_REDIRECT_URI=https://parley-app.onrender.com/api/auth/google/callback`, y registrar esa misma URI en Google Cloud Console.

## Límites del plan gratis

- **Se duermen**: cada servicio se apaga tras 15 minutos sin tráfico y tarda alrededor de un minuto en despertar. Reverb sigue despierto mientras haya alguien conectado, porque los pings del WebSocket cuentan como tráfico.
- **750 horas al mes** compartidas entre los servicios gratis de la cuenta.
- **La base gratis vence a los 30 días** de creada. Después hay que crear otra (se pierden los datos).
- **El disco no es persistente**: las fotos de perfil se pierden cuando `parley-app` se duerme o se redespliega.
- **Sin consola**: el plan gratis no tiene shell, así que migraciones y seeder corren solos al arrancar (`docker/render/iniciar.sh`).
