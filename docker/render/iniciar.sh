#!/bin/sh
set -e

# Render genera APP_KEY como base64 de 32 bytes, pero sin el prefijo que espera Laravel
case "$APP_KEY" in
    base64:*) ;;
    *) export APP_KEY="base64:$APP_KEY" ;;
esac

export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

php artisan config:cache
php artisan view:cache

if [ "$ROL" = "reverb" ]; then
    # Las migraciones las corre parley-app; Reverb necesita la tabla cache para arrancar
    until php artisan migrate:status --pending > /dev/null 2>&1; do
        echo "Esperando las migraciones de parley-app..."
        sleep 5
    done

    # El scheduler vive junto a Reverb: los servicios gratis de Render no tienen workers
    # y este contenedor sigue despierto mientras haya clientes conectados.
    php artisan schedule:work &
    exec php artisan reverb:start --host=0.0.0.0 --port="$PORT"
fi

php artisan migrate --force
php artisan storage:link --force

if [ "$SEMBRAR_DATOS" = "true" ] \
    && [ "$(php artisan tinker --execute='echo App\Models\User::count();' | tail -n 1)" = "0" ]; then
    php artisan db:seed --force
fi

exec php artisan serve --host=0.0.0.0 --port="$PORT" --no-reload
