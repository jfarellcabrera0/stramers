# Producción en Coolify

Sustituye al k3s de casa (`deploy/k8s`, que sigue en el repo como referencia). Coolify (https://infra.forgelabs.digital) clona este repo con una _deploy key_ de solo lectura, compila `deploy/Dockerfile` en el servidor (ARM64) y levanta `docker-compose.yml`: `web`, `worker`, `scheduler`, `reverb`, `postgres`, `backup` y `cloudflared`. El tráfico sigue entrando por el túnel de Cloudflare (y Cloudflare Access); no hay puertos publicados.

## Pipeline
Producción es el **servicio** `stramers` de Coolify (no la aplicación `stramers-app`, que queda parada y puede borrarse). `CI` en verde sobre `main` → `Imagen` publica `ghcr.io/jfarellcabrera0/stramers:<commit>` para amd64 y arm64 → `Despliegue` cambia la imagen de `web`, `worker`, `scheduler`, `reverb` y `migrate` en el compose del servicio y lo reinicia. `migrate` aplica las migraciones y el resto solo arranca si terminan bien. Si el servicio no arranca con la imagen nueva, el flujo restaura el compose anterior. También se puede lanzar a mano (Actions > Despliegue > Run workflow, con un commit cuya imagen ya esté publicada).

Hacen falta en GitHub el secreto `COOLIFY_TOKEN` (permisos Read + Write + Deploy: el flujo cambia el compose del servicio) y la variable `COOLIFY_URL`. `COOLIFY_SERVICE_UUID` es opcional: por defecto se usa el del servicio de producción. El paquete de GHCR es público, así que el servidor descarga la imagen sin credenciales.

## Qué hace antes de arrancar
- **Las migraciones son automáticas.** En cada despliegue, antes de arrancar la app, `predeploy-backup` hace una copia con `backup.sh` y `migrate` ejecuta `php artisan migrate --force`. Si falla cualquiera de los dos, la app nueva no arranca y el despliegue queda en fallido: mira los logs de esos dos servicios en Coolify. Una migración que no se pueda deshacer sigue necesitando revisión antes de fusionar.

## Qué NO hace el despliegue
- No cambia secretos ni variables: viven en `/srv/apps/stramers/*.env` del servidor.

## Servidor (`/srv/apps/stramers/`)
`app.env`, `secrets.env`, `tunnel.env` (600), `backup.sh`, `backup-loop.sh`, `pgdata/`, `storage/`, `backups/`. Las copias (03:00 UTC, 14 días) viven en el mismo servidor: haz también una copia fuera de él.

## Vuelta atrás
Despliega de nuevo el commit anterior: en Coolify (aplicación > Git) fija el commit, o revierte el merge en `main` y deja que corra la pipeline.

## Paso desde el servicio manual
En Coolify puede convivir un **servicio** `stramers` creado a mano (imagen fija, sin `predeploy-backup` ni `migrate`) con la **aplicación** `stramers-app` que despliega esta pipeline. Los dos montan `/srv/apps/stramers/pgdata` y usan el mismo `tunnel.env`: **nunca deben estar en marcha a la vez**, porque dos PostgreSQL sobre el mismo directorio de datos pueden corromperlo.

Para pasar de uno a otro:
1. Comprueba que hay una copia reciente en `/srv/apps/stramers/backups` y guarda otra fuera del servidor.
2. Para el servicio `stramers` y su túnel `stramers-tunnel` en Coolify y confirma con `docker ps` que no queda ningún contenedor de `postgres`, `backup` ni `cloudflared` suyo.
3. Despliega `stramers-app` (Actions > Despliegue o desde Coolify) y revisa los logs de `predeploy-backup` y `migrate`.
4. Si falla, para `stramers-app` antes de volver a arrancar el servicio.
5. Con `stramers-app` estable, borra el servicio y el túnel antiguos para que no se puedan arrancar por error.

En la aplicación, el puerto expuesto (`ports_exposes`) no se usa porque no hay dominio, pero si se pone, que sea 80 (el de `web`).

## Experimentos
Los interruptores de experimentos se definen como variables del servicio en Coolify (Environment Variables), no en `app.env`. Hoy solo hay uno: `STRAMERS_ESCENARIOS` (`true` o `false`). El flujo «Despliegue» añade al compose vivo `STRAMERS_ESCENARIOS=${STRAMERS_ESCENARIOS:-false}` en web, worker, scheduler, reverb y migrate, porque Coolify solo pasa a los contenedores las variables que el compose nombra. Ese valor tiene prioridad sobre `app.env`. Después de cambiarlo, redespliega; las partidas ya empezadas mantienen el valor con el que se crearon.
