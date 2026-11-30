# syntax=docker/dockerfile:1.7.1@sha256:a57df69d0ea827fb7266491f2813635de6f17269be881f696fbfdf2d83dda33e
#
# Imagen única de Stramers (ADR-0007): PHP 8.5 + Node 22 + interfaz compilada.
# Cada componente del despliegue es esta misma imagen con otro comando (web, reverb, worker, scheduler).
#
# Construir desde la raíz del repositorio:
#   docker build -f deploy/Dockerfile -t stramers:local .
#
# La imagen NO lleva .env ni secretos: todo llega por variables de entorno (ConfigMap y Secret).
# La caché de config/rutas/vistas se calcula al ARRANCAR (docker-entrypoint.sh), no aquí, porque
# depende de variables que solo existen en el entorno donde corre.

# Imágenes base fijadas por versión de parche y digest (obtenidos de Docker Hub el 2026-11-30, sin verificar
# firmas). Para actualizarlas: cambia la etiqueta y el digest a la vez.
ARG PHP_IMAGE=php:8.5.13-cli-bookworm@sha256:7594f2ba7a3bfef73dbf26d92b26d7247165a46040dc1950f015a9beb1242ccf
ARG NODE_IMAGE=node:22.23.5-bookworm-slim@sha256:be979e5523c76fa4d5ca4ebd3099078f220aa47ec39c48ad5b5df9314debd6eb
ARG COMPOSER_IMAGE=composer:2.8.12@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c

# --- Node: solo se copia su binario (el motor de combate lo lanza PHP en cada acción, ADR-0006).
FROM ${NODE_IMAGE} AS node-bin

# --- Composer: solo se copia su binario.
FROM ${COMPOSER_IMAGE} AS composer-bin

# --- Base común: PHP con las extensiones que usa la app + Composer + Node.
FROM ${PHP_IMAGE} AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libpng-dev libjpeg-dev libfreetype-dev libicu-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql gd intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY --from=node-bin /usr/local/bin/node /usr/local/bin/node

# --- Dependencias de PHP, solo las de producción.
FROM base AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

# --- Interfaz compilada. Vite importa Ziggy desde vendor/, así que necesita las dependencias de PHP.
FROM ${NODE_IMAGE} AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY --from=vendor /app/vendor ./vendor
COPY vite.config.js tailwind.config.js postcss.config.js jsconfig.json ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# --- Imagen final.
FROM base AS runtime
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PHP_CLI_SERVER_WORKERS=4

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-stramers.ini
COPY deploy/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Usuario sin privilegios (el manifiesto fija el mismo UID). `storage:link` apunta a storage/app/public,
# donde el despliegue monta el volumen de las imágenes de carta.
RUN useradd --uid 10001 --user-group --no-create-home --shell /usr/sbin/nologin stramers \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && mkdir -p bootstrap/cache storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs \
    && ln -sfn ../storage/app/public public/storage \
    && php artisan package:discover --ansi \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R stramers:stramers storage bootstrap/cache \
    && rm -f .env \
    && rm -rf /usr/bin/composer /root/.composer /root/.cache

USER 10001:10001
EXPOSE 8080
ENTRYPOINT ["docker-entrypoint.sh"]
# Servidor integrado de PHP con varios procesos (PHP_CLI_SERVER_WORKERS): suficiente para un grupo
# de amigos. Sirve public/ y delega lo demás en index.php (deploy/router.php).
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "deploy/router.php"]
