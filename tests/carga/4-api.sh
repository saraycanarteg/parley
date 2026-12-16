#!/usr/bin/env sh
# Prueba 4 completa: siembra 10 000 mensajes, mide la API y borra los datos de prueba aunque falle.
#
#   sh tests/carga/4-api.sh [mensajes]

set -eu

MENSAJES="${1:-10000}"
SEMILLA="$(docker compose exec -T app php tests/carga/sembrar.php sembrar "$MENSAJES")"

limpiar() {
    docker compose exec -T app php tests/carga/sembrar.php limpiar \
        "$(echo "$SEMILLA" | sed -E 's/.*"conversacionId":([0-9]+).*/\1/')" \
        $(echo "$SEMILLA" | grep -oE '"id":[0-9]+' | cut -d: -f2)
}
trap limpiar EXIT
trap 'exit 1' INT TERM

docker compose exec -T vite node tests/carga/4-api-sincronizacion.mjs "$SEMILLA"
