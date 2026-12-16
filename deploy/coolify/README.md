# Producción en Coolify

Sustituye al k3s de casa (`deploy/k8s`, que sigue en el repo como referencia). Coolify (https://infra.forgelabs.digital) clona este repo con una _deploy key_ de solo lectura, compila `deploy/Dockerfile` en el servidor (ARM64) y levanta `docker-compose.yml`: `web`, `worker`, `scheduler`, `reverb`, `postgres`, `backup` y `cloudflared`. El tráfico sigue entrando por el túnel de Cloudflare (y Cloudflare Access); no hay puertos publicados.

## Pipeline
`CI` (pruebas) → si termina en verde sobre `main`, el flujo `Despliegue` pide el despliegue a Coolify por su API y espera el resultado. También se puede lanzar a mano (Actions > Despliegue > Run workflow).

Hacen falta en GitHub el secreto `COOLIFY_TOKEN` (permisos Read + Deploy) y las variables `COOLIFY_URL` y `COOLIFY_APP_UUID`.

## Qué NO hace el despliegue
- **No aplica migraciones.** Antes de fusionar una unidad que traiga migraciones: copia de seguridad a mano y, tras el despliegue, `php artisan migrate --force` dentro del contenedor `web` (ver `deploy/README.md`, paso 7).
- No cambia secretos ni variables: viven en `/srv/apps/stramers/*.env` del servidor.

## Servidor (`/srv/apps/stramers/`)
`app.env`, `secrets.env`, `tunnel.env` (600), `backup.sh`, `backup-loop.sh`, `pgdata/`, `storage/`, `backups/`. Las copias (03:00 UTC, 14 días) viven en el mismo servidor: haz también una copia fuera de él.

## Vuelta atrás
Despliega de nuevo el commit anterior: en Coolify (aplicación > Git) fija el commit, o revierte el merge en `main` y deja que corra la pipeline.
