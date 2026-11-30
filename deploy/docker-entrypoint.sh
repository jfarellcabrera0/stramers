#!/bin/sh
# Calcula las cachés de Laravel al arrancar (no al construir la imagen, porque dependen de las
# variables de entorno del despliegue) y lanza el comando del contenedor.
# STRAMERS_OPTIMIZE=0 las desactiva (por ejemplo, para depurar un pod).
set -e

cd /var/www/html

# Falla cerrado: sin clave de aplicación /up respondería 200 y todas las páginas darían 500.
[ -n "${APP_KEY:-}" ] || { echo 'APP_KEY vacía: crea el Secret stramers-app (deploy/README.md)' >&2; exit 1; }

if [ "${STRAMERS_OPTIMIZE:-1}" = "1" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
fi

exec "$@"
