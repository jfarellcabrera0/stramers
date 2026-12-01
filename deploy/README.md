# Despliegue privado de Stramers (k3s + Cloudflare Tunnel)

Guía para la persona responsable (ADR-0007, CAP17). Una sesión de Claude **prepara** la imagen, los manifiestos y esta guía; **nunca aplica nada** al clúster. Todos los comandos de aquí los ejecutas tú.

- El juego es **solo para uso privado** (OQ-008): hay nombres de creadores reales. Por eso va detrás de Cloudflare Access (OQ-017).
- No se abre ningún puerto en casa: no hay `Ingress`, `NodePort` ni `LoadBalancer`. Solo `cloudflared` sale hacia Cloudflare.
- Ningún secreto está en el repositorio. Los `Secret` se crean a mano (paso 3).

## Qué incluye esta versión (v0.3/01, el tracer)
`web` (la aplicación), `postgres` (con volumen), `cloudflared` (el túnel) y las políticas de red. **Todavía no hay** websocket, colas, tareas programadas ni migraciones automáticas (v0.3/02). Desde v0.3/03 hay **copia diaria de la base de datos** (paso 11); **fuerza una antes de cada migración** (paso 7).

```
navegador ──https──▶ Cloudflare (Access: lista de emails) ──túnel──▶ cloudflared ──▶ web:80 ──▶ postgres:5432
                                                                      (pods del namespace `stramers`, sin puertos abiertos)
```

## 0. Requisitos
- k3s **1.27 o superior** (el `CronJob` usa `timeZone`, que versiones anteriores ignoran sin avisar y lanzarían la copia a las 04:00 UTC) con `kubectl` apuntando a él, y una clase de almacenamiento por defecto (k3s trae `local-path`).
- Espacio en disco del servidor: 10 GiB para Postgres y 1 GiB para las imágenes de carta (editables en `deploy/k8s/base/postgres.yaml` y `web.yaml`); 5 GiB más para las copias diarias (`deploy/k8s/base/backup-cronjob.yaml`; ver paso 11).
- Un dominio gestionado en Cloudflare y una cuenta de Cloudflare Zero Trust (el plan gratuito basta para un grupo de amigos).
- Arquitectura del servidor: la CI construye **linux/amd64**. Si tu servidor es ARM (por ejemplo, una Raspberry Pi), avísalo: hay que añadir `platforms: linux/arm64` al flujo de la imagen.

## 1. La imagen
Cada fusión en `main` con la CI en verde publica `ghcr.io/jfarellcabrera0/stramers:<sha-completo-del-commit>` (flujo `Imagen`). También puedes lanzarlo a mano desde la pestaña Actions (`Imagen` > Run workflow) una vez el flujo exista en `main`.

Busca el commit que quieres desplegar y comprueba que su imagen existe en GHCR (Packages del repositorio).

**El paquete de GHCR debe ser privado y no hacerse público nunca:** la imagen lleva el catálogo (`database/data/cartas.json`) con nombres de creadores reales y el juego es solo para uso privado (OQ-008). Por tanto k3s necesita credenciales para descargarlo. Crea un token clásico de GitHub con solo el permiso `read:packages` y guárdalo como `Secret` (el manifiesto de `web` ya lo referencia con el nombre `ghcr-pull`). El token se lee sin eco y no queda en el historial ni en `ps`:

```bash
kubectl create namespace stramers          # si aún no existe (el paso 5 también lo crea)
read -rsp 'Token read:packages de GitHub: ' GHCR_TOKEN; echo
kubectl -n stramers create secret docker-registry ghcr-pull \
  --docker-server=ghcr.io --docker-username=<tu-usuario-de-github> --docker-password="$GHCR_TOKEN"
unset GHCR_TOKEN
```

## 2. Cloudflare: el túnel y Cloudflare Access
Esto se configura en el panel de Cloudflare; no se puede automatizar desde el repositorio.

**Túnel** (Zero Trust > Networks > Tunnels):
1. *Create a tunnel* > tipo **Cloudflared** > nombre `stramers`.
2. Copia el **token** del túnel (lo usarás en el paso 3). No lo pegues en ningún fichero del repositorio ni en el chat.
3. En *Published application routes* (*Public hostname*): añade tu dominio, por ejemplo `juego.midominio.com`, con servicio **HTTP** y URL `web.stramers.svc.cluster.local:80`.
4. No ejecutes el comando de instalación que muestra el panel: el túnel ya lo levanta `deploy/k8s/base/cloudflared.yaml` dentro del clúster.

**Cloudflare Access** (OQ-017, opción A: lista de emails). Sin esto, **cualquiera con la URL llega al registro del juego**; no despliegues sin completarlo:
1. Zero Trust > Access > Applications > *Add an application* > **Self-hosted**.
2. Dominio de la aplicación: el mismo nombre de host que el túnel (`juego.midominio.com`), ruta vacía (toda la web).
3. Política **Allow** con la regla *Emails*: añade el email de cada persona autorizada. Sin otra política que permita más: lo que no está permitido queda denegado.
4. Método de acceso: *One-time PIN* (código por email) es el más sencillo. Elige la duración de sesión que prefieras.
5. Para dar de alta o baja a un amigo: edita esa lista en el panel. No hay que tocar el clúster ni la aplicación.

## 3. Secretos
Se crean en el clúster, nunca en el repositorio. Los valores se generan en variables de tu terminal, se muestran **una vez** para que los guardes en tu gestor de contraseñas, y no quedan en el historial ni en la lista de procesos (los tokens se leen con `read -rs`, sin eco).

```bash
kubectl create namespace stramers    # si no existe

# APP_KEY: clave de cifrado de Laravel. DB_PASSWORD: contraseña de Postgres (la usan la web y la base).
APP_KEY="base64:$(openssl rand -base64 32)"
DB_PASSWORD="$(openssl rand -hex 24)"
echo "Guarda estos valores ahora:"; echo "APP_KEY=$APP_KEY"; echo "DB_PASSWORD=$DB_PASSWORD"
printf '%s' "$APP_KEY" | kubectl -n stramers create secret generic stramers-app \
  --from-file=APP_KEY=/dev/stdin --from-literal=DB_PASSWORD="$DB_PASSWORD" --dry-run=client -o yaml | kubectl apply -f -
unset APP_KEY DB_PASSWORD

# Token del túnel (el del paso 2): se pega sin eco.
read -rsp 'Token del túnel de Cloudflare: ' TUNNEL_TOKEN; echo
printf '%s' "$TUNNEL_TOKEN" | kubectl -n stramers create secret generic cloudflared-token \
  --from-file=TUNNEL_TOKEN=/dev/stdin
unset TUNNEL_TOKEN
```

Equivalente en YAML, **solo como ejemplo con marcadores; no lo guardes en el repositorio con valores reales**:

```yaml
apiVersion: v1
kind: Secret
metadata:
  name: stramers-app
  namespace: stramers
type: Opaque
stringData:
  APP_KEY: "<base64:CLAVE_GENERADA>"
  DB_PASSWORD: "<CONTRASENA_GENERADA>"
```

**Pierdes `APP_KEY`, pierdes las sesiones y lo cifrado**; guárdala aparte. Si no la guardaste, puedes recuperarla mientras el `Secret` exista: `kubectl -n stramers get secret stramers-app -o jsonpath='{.data.APP_KEY}' | base64 -d`. Cambiar `DB_PASSWORD` después de crear la base **no** cambia la contraseña ya guardada en Postgres (solo se usa al crear el volumen).

## 4. Fijar la imagen y el dominio
Edita la superposición `deploy/k8s/overlays/casa/`:
- `kustomization.yaml`: sustituye `REEMPLAZAR-SHA-DEL-COMMIT` por el commit completo (paso 1).
- `dominio.yaml`: sustituye `REEMPLAZAR-DOMINIO` por `https://juego.midominio.com` (con `https`, sin barra final).

Antes de aplicar, mira qué se va a crear (no cambia nada):

```bash
kubectl kustomize deploy/k8s/overlays/casa | less
```

## 5. Primer despliegue
```bash
kubectl apply -k deploy/k8s/overlays/casa
kubectl -n stramers rollout status statefulset/postgres
kubectl -n stramers rollout status deployment/web
kubectl -n stramers rollout status deployment/cloudflared
```

La base está vacía: crea las tablas y carga **solo el catálogo de cartas** (idempotente):

```bash
kubectl -n stramers exec deploy/web -- php artisan migrate --force
kubectl -n stramers exec deploy/web -- php artisan db:seed --class=CardSeeder --force
```

> **No ejecutes `php artisan db:seed` a secas en producción:** el sembrador general crea además el usuario de pruebas `test@example.com` con una contraseña conocida.

Para tu cuenta de administración: regístrate en la web y marca la cuenta como administradora:

```bash
kubectl -n stramers exec -it deploy/web -- php artisan tinker
# dentro: App\Models\User::where('email', 'tu@email')->update(['is_admin' => true]);
```

(El usuario sin privilegios no tiene directorio personal: si `tinker` se queja de que no puede escribir su configuración, lánzalo con `HOME=/tmp`: `kubectl -n stramers exec -it deploy/web -- env HOME=/tmp php artisan tinker`.)

## 6. Comprobar
1. **Dentro del clúster:** `kubectl -n stramers get pods` (todos `Running` y `READY`), y
   `kubectl -n stramers port-forward svc/web 8080:80` y `curl -i http://127.0.0.1:8080/up` devuelve `200`.
2. **Por el túnel y con Access (CAP17-F01-AC03):**
   - Desde una ventana de incógnito, `https://juego.midominio.com` te lleva primero a la pantalla de acceso de Cloudflare, no al juego.
   - Entra con un email **de la lista**: llegas al juego.
   - Con un email **que no está en la lista** no recibes código y no pasas.
   - `curl -sI https://juego.midominio.com/up` devuelve una redirección (302) a `cloudflareaccess.com`, no un `200`.
3. **Sin puertos abiertos:** desde fuera de tu red, escanea la IP pública de casa (por ejemplo, `nmap -Pn <ip>`): no debe haber puertos abiertos por esto. En el servidor, `kubectl get svc -A` no muestra ningún `NodePort` ni `LoadBalancer` de Stramers.
4. **Reinicio automático:** `kubectl -n stramers delete pod -l app.kubernetes.io/name=web` y comprueba que vuelve a estar `Ready` solo. Si una sonda falla, k3s reinicia el pod.

Apunta el resultado (qué comprobaste y qué viste) en el PR.

Si las sondas fallan con las políticas de red activas, `kubectl -n stramers describe pod <pod>` lo muestra; para descartarlo, `kubectl -n stramers delete networkpolicy default-deny-ingress` (y vuelve a aplicar después).

## 7. Actualizar a una versión nueva
Una versión con migraciones **no puede servir** mientras el código viejo siga atendiendo (GAP-033): si el código antiguo sirviera tras migrar, crearía partidas con un estado que el motor nuevo no entiende y esos jugadores quedarían bloqueados hasta 24 h. Por eso:

```bash
# 0. Copia de seguridad ahora mismo (la misma del CronJob diario; espera a que termine y mira el registro).
kubectl -n stramers create job --from=cronjob/postgres-backup pre-migracion
until kubectl -n stramers get job pre-migracion -o jsonpath='{.status.conditions[*].type}' | grep -Eq 'Complete|Failed'; do sleep 5; done
kubectl -n stramers get job pre-migracion -o jsonpath='{.status.conditions[*].type}'; echo   # debe decir «Complete»; si dice «Failed», NO sigas: mira el registro
kubectl -n stramers logs job/pre-migracion      # debe contener «copia hecha: stramers-AAAAMMDD.sql.gz» (después vienen las líneas de la retención)
kubectl -n stramers delete job pre-migracion

# 1. Ventana de mantenimiento: la web responde 503 a todo salvo /up (las sondas siguen funcionando).
kubectl -n stramers exec deploy/web -- php artisan down

# 2. Cambia la etiqueta en overlays/casa/kustomization.yaml y aplica.
kubectl apply -k deploy/k8s/overlays/casa
kubectl -n stramers rollout status deployment/web

# 3. Migra con el código nuevo (Postgres ejecuta cada migración en una transacción: si falla, no queda a medias).
kubectl -n stramers exec deploy/web -- php artisan migrate --force

# 4. Abre de nuevo.
kubectl -n stramers exec deploy/web -- php artisan up
```

**La versión que lleva la semilla de 128 bits (v0.2.1/01) exige esta ventana de mantenimiento:** su migración reescribe las semillas fila a fila y abandona las partidas en curso. Avisa a los jugadores antes.

Si la migración falla: sigue en `down`, arregla o vuelve a la etiqueta anterior (paso siguiente) y ejecuta `php artisan up` cuando la web sirva una versión coherente con la base.

## 8. Marcha atrás (rollback)
- **Solo código** (la versión nueva falla y no hubo migraciones nuevas): pon la etiqueta anterior en `overlays/casa/kustomization.yaml` y `kubectl apply -k deploy/k8s/overlays/casa`, o `kubectl -n stramers rollout undo deployment/web`.
- **Con migraciones aplicadas:** no ejecutes `migrate:rollback` por costumbre: el `down()` de la semilla de 128 bits no puede devolver los valores originales. Restaura la copia del paso 7.0 siguiendo el paso 11.4 (restauración en una base nueva y cambio de nombre), con la web parada.

## 9. Lo que NO hace esta versión
Websocket de Reverb, trabajador de colas, tareas programadas de la aplicación y `Job` de migraciones (v0.3/02); copias de seguridad automáticas fuera de casa. Reiniciar el pod de Postgres conserva los datos (están en el volumen); las copias diarias (paso 11) protegen de un borrado o una migración mala, pero **viven en el mismo disco**: un fallo del disco se las lleva también. Saca copias fuera de casa (paso 11.6).

## 10. Resumen: qué tienes que aportar tú
| Qué | Dónde |
|---|---|
| Dominio en Cloudflare y su nombre de host | pasos 2 y 4 |
| Token del túnel | paso 2 y 3 (`Secret cloudflared-token`) |
| Lista de emails autorizados en Cloudflare Access | paso 2 |
| `APP_KEY` y `DB_PASSWORD` generados y guardados fuera del clúster | paso 3 |
| Visibilidad del paquete en GHCR (o token `read:packages`) | paso 1 |
| Disco libre en el servidor (10 GiB + 1 GiB de partida) y arquitectura (amd64 o ARM) | paso 0 |
| Aplicar los manifiestos y anotar en el PR lo comprobado | pasos 5 y 6 |
| Restaurar una copia real una vez (prueba de v0.3/03) y anotarlo en el PR | paso 11.5 |
| (Recomendado) sacar copias fuera de casa y vigilar el disco | paso 11.6 |

## 11. Copias de seguridad y restauración (v0.3/03, CAP17-F01-AC04)
Qué hay: el `CronJob` `postgres-backup` (`deploy/k8s/base/backup-cronjob.yaml`) hace cada día a las **04:00 (hora de Madrid)** un `pg_dump` de la base en un volumen aparte (`backups`, 5 GiB) con el nombre `stramers-AAAAMMDD.sql.gz` (fecha UTC). Escribe en un temporal y lo renombra (nunca queda una copia a medias), comprueba que el gzip está íntegro y completo, deja el fichero con permisos 600 y **borra las de más de 14 días**. La retención nunca borra la copia recién hecha ni todas: no hace nada si la hora del sistema marca una fecha imposible, si alguna copia tiene fecha futura o si no queda ninguna reciente. Los scripts son `deploy/k8s/base/backup/backup.sh` y `restore.sh` (viajan en el ConfigMap `backup-scripts`). La contraseña llega por entorno desde el Secret `stramers-app` y el pod solo puede salir hacia `postgres:5432` y DNS (NetworkPolicy `backup-egress-postgres-only`). El `CronJob` se crea con `kubectl apply -k` (paso 5): no hay nada más que instalar.

### 11.1 Comprobar que se hacen
```bash
kubectl -n stramers get cronjob postgres-backup            # SUSPEND False; LAST SCHEDULE reciente
kubectl -n stramers get jobs -l app.kubernetes.io/name=backup   # los últimos 3 correctos y 3 fallidos
kubectl -n stramers logs job/<nombre-del-job>              # contiene «copia hecha: stramers-AAAAMMDD.sql.gz (N bytes)», seguida de las líneas de la retención
```
Para ver los ficheros, lanza el pod de restauración (paso 11.3) y `kubectl -n stramers exec postgres-restore -- ls -l /backups`: debe haber una por día, hasta 14, con tamaño razonable (no 0). Primera vez, sin esperar a las 04:00: `kubectl -n stramers create job --from=cronjob/postgres-backup prueba-1` y borra el Job después. Si un Job falla (`Error`), `logs` dice por qué; con la web sirviendo nada se rompe, pero **ese día no hay copia**: revísalo cada semana.

### 11.2 Espacio
El volumen `backups` pide 5 GiB, pero `local-path` **no impone el tamaño**: vigila el disco del servidor (`df -h /var/lib/rancher/k3s/storage`). Cada copia pesa una fracción de la base; si crece, súbelo en `backup-cronjob.yaml`.

### 11.3 Restaurar una copia (en una base NUEVA, sin tocar la viva)
Esto es seguro hacerlo con el juego en marcha: crea otra base, `stramers_restore`, al lado.
```bash
# 1. Pod auxiliar con el volumen de copias (solo lectura) y los scripts. Si quedó uno de antes (termina solo a las 4 h
#    pero NO se borra), bórralo primero: un `apply` sobre un pod terminado no lo vuelve a arrancar.
kubectl -n stramers delete pod postgres-restore --ignore-not-found
kubectl apply -f deploy/k8s/restore/restore-pod.yaml
kubectl -n stramers wait --for=condition=Ready pod/postgres-restore --timeout=2m
kubectl -n stramers exec postgres-restore -- ls -l /backups

# 2. Restaura la copia elegida en la base nueva (falla si ya existe o si se llama como la viva).
kubectl -n stramers exec postgres-restore -- sh /scripts/restore.sh /backups/stramers-AAAAMMDD.sql.gz stramers_restore
```
La salida acaba con el número de filas de cada tabla de la base restaurada.

### 11.4 Verificar y, solo si hace falta, sustituir la base viva
Verifica antes de nada:
```bash
# Filas de la copia restaurada y de la viva (la de la copia debe ser igual o menor, según lo que ocurrió después).
kubectl -n stramers exec postgres-restore -- psql -X -At -d stramers_restore -c "select count(*) from users; select max(migration) from migrations;"
kubectl -n stramers exec postgres-restore -- psql -X -At -d stramers         -c "select count(*) from users; select max(migration) from migrations;"
```
Si solo querías **comprobar** la copia, termina aquí (paso 11.7). Si hay que **sustituir** la base viva (borrado, migración mala), **para primero la web**: `php artisan down` no basta, porque el estado de mantenimiento se guarda en la base (`APP_MAINTENANCE_STORE=database`) y la restaurada traería el estado de la fecha de la copia.
```bash
kubectl -n stramers scale deployment/web --replicas=0       # la web (y las sondas de Cloudflare) devuelven error: es la ventana
kubectl -n stramers exec postgres-restore -- psql -X -v ON_ERROR_STOP=1 -d postgres -c "ALTER DATABASE stramers RENAME TO stramers_anterior" -c "ALTER DATABASE stramers_restore RENAME TO stramers"
kubectl -n stramers scale deployment/web --replicas=1
kubectl -n stramers rollout status deployment/web
```
`stramers_anterior` conserva lo que había (no hace falta otra copia). **Si la segunda orden falla, la viva se queda sin nombre** (`stramers_anterior`): deshaz con `kubectl -n stramers exec postgres-restore -- psql -X -d postgres -c "ALTER DATABASE stramers_anterior RENAME TO stramers"` antes de subir la web. Si `RENAME` se queja de conexiones abiertas, la web no está a 0 o hay una sesión viva (`select pid, usename, application_name from pg_stat_activity where datname = 'stramers'`). Comprueba el juego (entra, mira «Mis cartas») y, si la copia es de **antes** de una migración, vuelve a la imagen anterior (paso 8) o migra (paso 7). Cuando estés seguro, borra la base apartada: `psql -d postgres -c "DROP DATABASE stramers_anterior"`.

### 11.5 Prueba REAL de restauración (la hace la persona responsable)
La CI prueba los scripts con un Postgres de pruebas; **lo que falta lo pruebas tú, una vez, en tu k3s**, y lo anotas en el PR de v0.3/03:
1. Lanza una copia (11.1) y comprueba el registro.
2. Restaura esa copia en `stramers_restore` (11.3) y compara las filas con la viva (11.4).
3. Basta con las filas y la última migración; probar el juego contra la base restaurada es opcional.
4. Limpia: `psql -d postgres -c "DROP DATABASE stramers_restore"` y `kubectl -n stramers delete pod postgres-restore`.
5. Comprueba expresamente que el Job de copia **sale bien por la NetworkPolicy de salida** (`backup-egress-postgres-only`, aplicada por primera vez sin probar): en el paso 1 el registro debe llegar a «copia hecha»; si se queda esperando o falla con `could not translate host name` o `timeout`, la política de salida (DNS o puerto) no encaja con tu k3s: anótalo en el PR (se puede quitar con `kubectl -n stramers delete networkpolicy backup-egress-postgres-only` mientras se corrige).
6. Anota en el PR: la fecha, el nombre del fichero, las filas de `users` en cada base y cuánto tardó.

### 11.6 Sacar las copias de casa (recomendado, no automático)
El volumen de copias está en el mismo disco que la base: **protege de un borrado, no del fallo del propio disco**. Copia de vez en cuando las `.sql.gz` fuera de casa, a mano:
```bash
kubectl -n stramers delete pod postgres-restore --ignore-not-found   # por si quedó uno terminado
kubectl apply -f deploy/k8s/restore/restore-pod.yaml
kubectl -n stramers wait --for=condition=Ready pod/postgres-restore --timeout=2m
kubectl -n stramers cp postgres-restore:/backups/stramers-AAAAMMDD.sql.gz ./stramers-AAAAMMDD.sql.gz
```
y súbela a donde prefieras (un disco externo, o con `rclone` a un almacenamiento en la nube). Recuerda que contiene los datos de los jugadores: guárdala cifrada o en un sitio privado. Automatizarlo queda fuera de esta versión (el «Fuera de alcance» de la unidad v0.3/03: copias fuera de casa automatizadas).

### 11.7 Limpieza
`kubectl -n stramers delete pod postgres-restore` cuando termines. El pod termina solo a las 4 h, pero **no se borra**: bórralo tú (`kubectl -n stramers delete pod postgres-restore --ignore-not-found`).
