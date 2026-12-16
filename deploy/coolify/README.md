# Producción en Coolify

Sustituye al k3s de casa (`deploy/k8s`, que sigue en el repo como referencia). Coolify (https://infra.forgelabs.digital) clona este repo con una _deploy key_ de solo lectura, compila `deploy/Dockerfile` en el servidor (ARM64) y levanta `docker-compose.yml`: `web`, `worker`, `scheduler`, `reverb`, `postgres`, `backup` y `cloudflared`. El tráfico sigue entrando por el túnel de Cloudflare (y Cloudflare Access); no hay puertos publicados.

## Pipeline
`CI` (pruebas) → si termina en verde sobre `main`, el flujo `Despliegue` pide el despliegue a Coolify por su API y espera el resultado. También se puede lanzar a mano (Actions > Despliegue > Run workflow).

Hacen falta en GitHub el secreto `COOLIFY_TOKEN` (permisos Read + Deploy) y la variable `COOLIFY_URL`. `COOLIFY_APP_UUID` es opcional: por defecto se usa el de la aplicación de producción.

## Qué hace antes de arrancar
- **Las migraciones son automáticas.** En cada despliegue, antes de arrancar la app, `predeploy-backup` hace una copia con `backup.sh` y `migrate` ejecuta `php artisan migrate --force`. Si falla cualquiera de los dos, la app nueva no arranca y el despliegue queda en fallido: mira los logs de esos dos servicios en Coolify. Una migración que no se pueda deshacer sigue necesitando revisión antes de fusionar.

## Qué NO hace el despliegue
- No cambia secretos ni variables: viven en `/srv/apps/stramers/*.env` del servidor.

## Servidor (`/srv/apps/stramers/`)
`app.env`, `secrets.env`, `tunnel.env` (600), `backup.sh`, `backup-loop.sh`, `pgdata/`, `storage/`, `backups/`. Las copias (03:00 UTC, 14 días) viven en el mismo servidor: haz también una copia fuera de él.

## Vuelta atrás
Despliega de nuevo el commit anterior: en Coolify (aplicación > Git) fija el commit, o revierte el merge en `main` y deja que corra la pipeline.
