#!/bin/sh
# Calcula las cachés de Laravel al arrancar (no al construir la imagen, porque dependen de las
# variables de entorno del despliegue) y lanza el comando del contenedor.
# STRAMERS_OPTIMIZE=0 las desactiva (por ejemplo, para depurar un pod).
set -e

cd /var/www/html

if [ "${STRAMERS_OPTIMIZE:-1}" = "1" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
fi

exec "$@"
