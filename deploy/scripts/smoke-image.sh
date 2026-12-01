#!/usr/bin/env bash
# Arranca la imagen y comprueba lo que promete CAP17-F01-AC01: arranca, /up responde 200,
# lleva la interfaz compilada, PHP 8.5 y Node 22, y no lleva .env ni corre como root.
# Uso: deploy/scripts/smoke-image.sh <imagen>
set -euo pipefail

IMAGE="${1:?Uso: smoke-image.sh <imagen>}"
NAME="stramers-smoke-$$"
PORT="${SMOKE_PORT:-18080}"

cleanup() {
    docker logs "$NAME" 2>&1 | tail -n 40 || true
    docker rm -f "$NAME" >/dev/null 2>&1 || true
}
trap cleanup EXIT

fail() { echo "FALLO: $*" >&2; exit 1; }

# La clave solo existe en este contenedor desechable; no es un secreto de nadie.
APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"

docker run -d --name "$NAME" -p "127.0.0.1:${PORT}:8080" \
    -e APP_KEY="$APP_KEY" \
    -e APP_URL="http://localhost:${PORT}" \
    -e DB_CONNECTION=sqlite -e DB_DATABASE=":memory:" \
    "$IMAGE" >/dev/null

code=000
for _ in $(seq 1 30); do
    code="$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${PORT}/up" || true)"
    [ "$code" = "200" ] && break
    sleep 2
done
[ "$code" = "200" ] || fail "/up devolvió $code"
echo "OK /up responde 200"

status() { curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${PORT}$1" || true; }
[ "$(status /build/manifest.json)" = 200 ] || fail "el router no sirve los estáticos (/build/manifest.json)"
[ "$(status /.env)" = 404 ] || fail "/.env no da 404"
[ "$(status /x.php)" = 404 ] || fail "/x.php no da 404 (se ejecuta o se expone un .php)"
echo "OK estáticos servidos; /.env y /x.php dan 404"

run() { docker exec "$NAME" "$@"; }

[ "$(run id -u)" != "0" ] || fail "el contenedor corre como root"
run php -r 'exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 5 ? 0 : 1);' || fail "PHP no es 8.5"
run node -e 'process.exit(process.versions.node.startsWith("22.") ? 0 : 1)' || fail "Node no es 22"
run test -f public/build/manifest.json || fail "falta la interfaz compilada (public/build/manifest.json)"
run test -f resources/js/Game/server/cli.js || fail "falta el motor de combate"
run test ! -e .env || fail "la imagen lleva un .env"
[ "$(run printenv APP_ENV)" = production ] || fail "APP_ENV no es production"
[ "$(run printenv APP_DEBUG)" = false ] || fail "APP_DEBUG no es false"
echo "OK imagen: no root, PHP 8.5, Node 22, interfaz compilada, sin .env, producción"

# Imagen de ejecución adelgazada (GAP-038): conserva lo que usa la app y no lleva git, Composer ni cabeceras -dev.
modules="$(run php -m)"
for ext in pdo_pgsql pgsql gd intl zip pcntl; do
    grep -qix "$ext" <<<"$modules" || fail "falta la extensión $ext de PHP"
done
run php -r 'exit(function_exists("imagecreatetruecolor") && class_exists("NumberFormatter") && class_exists("ZipArchive") ? 0 : 1);' || fail "gd, intl o zip no funcionan"
for tool in git composer; do
    run sh -c "command -v $tool" >/dev/null 2>&1 && fail "la imagen de ejecución lleva $tool"
done
for header in /usr/include/libpq-fe.h /usr/include/zip.h; do
    run test -e "$header" && fail "la imagen de ejecución lleva cabeceras -dev ($header)"
done
# Los demás componentes son esta misma imagen con otro comando (ADR-0007, ADR-0008).
# Se captura la lista entera: `grep -q` cerraría la tubería a mitad y `docker exec` recibiría SIGPIPE (pipefail).
commands="$(run php artisan list --raw)"
for command in reverb:start queue:work schedule:work migrate; do
    grep -q "^${command} " <<<"$commands" || fail "php artisan no conoce $command"
done
# El navegador se conecta a Reverb por el dominio público con los valores fijados al compilar (GAP-040).
run sh -c 'grep -rlq "VITE_REVERB_APP_KEY:\"stramers\"" public/build/assets' || fail "la clave de Reverb del navegador no está fijada en la interfaz"
echo "OK imagen adelgazada: extensiones de PHP, sin git/Composer/-dev, comandos de cada componente, clave de Reverb"
