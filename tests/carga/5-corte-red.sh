#!/usr/bin/env sh

set -eu

SIN_RED="${1:-120}"
RED=parley_default
CLIENTE=parley-carga-red
SEMILLA="$(docker compose exec -T app php tests/carga/sembrar.php sembrar 100)"
CONVERSACION="$(echo "$SEMILLA" | sed -E 's/.*"conversacionId":([0-9]+).*/\1/')"
IDS="$(echo "$SEMILLA" | grep -oE '"id":[0-9]+' | cut -d: -f2)"
EMISOR="$(echo "$IDS" | head -1)"

limpiar() {
    docker network connect "$RED" "$CLIENTE" 2>/dev/null || true
    docker rm -f "$CLIENTE" >/dev/null 2>&1 || true
    docker compose exec -T app php tests/carga/sembrar.php limpiar "$CONVERSACION" $IDS >/dev/null
}
trap limpiar EXIT
trap 'exit 1' INT TERM

docker compose run -d --name "$CLIENTE" --no-deps vite node tests/carga/5-corte-red.mjs "$SEMILLA" >/dev/null

until docker logs "$CLIENTE" 2>&1 | grep -q '"evento":"listo"'; do sleep 1; done
sleep 5

CORTE="$(date +%s%3N)"
docker network disconnect "$RED" "$CLIENTE"
echo "red cortada; vuelve en $SIN_RED s" >&2

sleep 10
docker compose exec -T app php tests/carga/sembrar.php agregar "$CONVERSACION" "$EMISOR" 50 >&2

sleep "$((SIN_RED - 10))"
VUELTA="$(date +%s%3N)"
docker network connect "$RED" "$CLIENTE"
echo "red restablecida" >&2

timeout 180 docker wait "$CLIENTE" >/dev/null || echo "el cliente no terminó a tiempo" >&2
docker logs "$CLIENTE" 2>&1 | docker compose exec -T vite node tests/carga/5-corte-red.mjs --resumir "$CORTE" "$VUELTA"
