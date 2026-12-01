# Despliegue privado de Stramers (k3s + Cloudflare Tunnel)

Guía para la persona responsable (ADR-0007, CAP17). Una sesión de Claude **prepara** la imagen, los manifiestos y esta guía; **nunca aplica nada** al clúster. Todos los comandos de aquí los ejecutas tú.

- El juego es **solo para uso privado** (OQ-008): hay nombres de creadores reales. Por eso va detrás de Cloudflare Access (OQ-017).
- No se abre ningún puerto en casa: no hay `Ingress`, `NodePort` ni `LoadBalancer`. Solo `cloudflared` sale hacia Cloudflare.
- Ningún secreto está en el repositorio. Los `Secret` se crean a mano (paso 3).

## Qué incluye esta versión (v0.3/02)
Seis componentes, todos con la **misma imagen** salvo Postgres y el túnel (comando distinto en cada uno):

| Componente | Qué es | Sonda de salud (k3s lo reinicia si falla) |
|---|---|---|
| `web` | la aplicación (`php -S`, puerto 8080) | HTTP `/up` (arranque, vida y disponibilidad) |
| `reverb` | el websocket del juego (`php artisan reverb:start`, puerto 8080, ADR-0008) | HTTP `/up` de Reverb |
| `worker` | el trabajador de colas (`queue:work`): hoy, invitaciones e inicio de partida por la cola (los turnos con tiempo límite llegan en v0.3/07 y 08) | vida: el proceso principal es `queue:work`; disponibilidad: la base responde |
| `scheduler` | las tareas programadas (`schedule:work`, cada minuto), entre ellas el abandono de partidas de 24 h | vida: el proceso principal es `schedule:work`; disponibilidad: la base responde |
| `postgres` | la base de datos (con volumen) | `pg_isready` |
| `cloudflared` | el túnel (2 réplicas) | HTTP `/ready` |

Y un **`Job` de migraciones** (`migrate`) que se crea en cada actualización **antes** de cambiar la imagen de los demás (paso 7). **Todavía no hay** copias de seguridad automáticas (v0.3/03): **haz una copia a mano antes de cada migración**.

```
navegador ──https──▶ Cloudflare (Access: lista de emails) ──túnel──▶ cloudflared ──/──────▶ web:80 ──▶ postgres:5432
                          (misma URL: /app/ es el websocket)          (2 pods)      └─/app/─▶ reverb:8080
                                                                                  web y worker publican en reverb:8080
(pods del namespace `stramers`, sin puertos abiertos; salida de red denegada salvo lo imprescindible)
```

Red (GAP-038): tanto la entrada como la **salida** de todos los pods están denegadas salvo `web`/`worker`/`scheduler`/`migrate` → `postgres:5432`, `web`/`worker` → `reverb:8080`, `cloudflared` → `web`, `reverb` e Internet (puerto 7844 y 443, sin redes privadas) y el DNS del clúster para todos. El namespace aplica Pod Security `restricted`: ningún pod puede correr como root ni escalar privilegios.

## 0. Requisitos
- k3s con `kubectl` apuntando a él, y una clase de almacenamiento por defecto (k3s trae `local-path`).
- Espacio en disco del servidor: 10 GiB para Postgres y 1 GiB para las imágenes de carta (editables en `deploy/k8s/base/postgres.yaml` y `web.yaml`); las copias de v0.3/03 necesitarán más.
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
3. En *Published application routes* (*Public hostname*) añade **dos** rutas para el mismo dominio, por ejemplo `juego.midominio.com`, **en este orden** (la más específica primero):
   1. Ruta del **websocket**: *Path* `^/app/` (expresión regular), servicio **HTTP** y URL `reverb.stramers.svc.cluster.local:8080`.
   2. Ruta de la **web**: sin *Path*, servicio **HTTP** y URL `web.stramers.svc.cluster.local:80`.

   Solo `/app/` llega a Reverb: la API interna de Reverb (`/apps/...`, con la que el servidor publica eventos) no sale por el túnel. El navegador abre `wss://juego.midominio.com/app/stramers` (mismo dominio, puerto 443) y pasa por Cloudflare Access con la misma sesión que la web.
4. No ejecutes el comando de instalación que muestra el panel: el túnel ya lo levanta `deploy/k8s/base/cloudflared.yaml` dentro del clúster.

**Cloudflare Access** (OQ-017, opción A: lista de emails). Sin esto, **cualquiera con la URL llega al registro del juego**; no despliegues sin completarlo:
1. Zero Trust > Access > Applications > *Add an application* > **Self-hosted**.
2. Dominio de la aplicación: el mismo nombre de host que el túnel (`juego.midominio.com`), ruta vacía (toda la web, también `/app/`).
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

# REVERB_APP_SECRET: con él el servidor firma lo que publica en Reverb. Secret aparte, vacío en el repositorio.
REVERB_APP_SECRET="$(openssl rand -hex 32)"
echo "REVERB_APP_SECRET=$REVERB_APP_SECRET"
printf '%s' "$REVERB_APP_SECRET" | kubectl -n stramers create secret generic stramers-reverb \
  --from-file=REVERB_APP_SECRET=/dev/stdin
unset REVERB_APP_SECRET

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

El tercer secreto es `stramers-reverb` (clave `REVERB_APP_SECRET`). Con tres `Secret` (`stramers-app`, `stramers-reverb` y `cloudflared-token`) y, si el paquete es privado, `ghcr-pull`, no queda ningún secreto en el repositorio. Si ya tenías una instalación de v0.3/01, crea `stramers-reverb` **antes** de aplicar esta versión (si no, los pods nuevos no arrancan: `CreateContainerConfigError`).

**Pierdes `APP_KEY`, pierdes las sesiones y lo cifrado**; guárdala aparte. Si no la guardaste, puedes recuperarla mientras el `Secret` exista: `kubectl -n stramers get secret stramers-app -o jsonpath='{.data.APP_KEY}' | base64 -d`. Cambiar `DB_PASSWORD` después de crear la base **no** cambia la contraseña ya guardada en Postgres (solo se usa al crear el volumen).

## 4. Fijar la imagen y el dominio
- `deploy/k8s/overlays/version/kustomization.yaml`: sustituye `REEMPLAZAR-SHA-DEL-COMMIT` por el commit completo (paso 1). Es el **único sitio** de la versión: lo usan a la vez los `Deployment` (`overlays/casa`) y el `Job` de migraciones (`overlays/casa-migrate`).
- `deploy/k8s/overlays/casa/dominio.yaml`: sustituye `REEMPLAZAR-DOMINIO` en **dos** líneas: `APP_URL` por `https://juego.midominio.com` (con `https`, sin barra final) y `REVERB_ALLOWED_ORIGINS` por `juego.midominio.com` (solo el nombre de host). Reverb solo deja abrir un websocket desde ese origen (GAP-040); si lo dejas sin sustituir, rechaza todos (el juego funciona sin tiempo real).

Antes de aplicar, mira qué se va a crear (no cambia nada):

```bash
kubectl kustomize deploy/k8s/overlays/casa | less
kubectl kustomize deploy/k8s/overlays/casa-migrate | less
```

## 5. Primer despliegue
```bash
kubectl apply -k deploy/k8s/overlays/casa
kubectl -n stramers rollout status statefulset/postgres
```

La base está vacía: antes de que nadie entre, crea las tablas con el `Job` de migraciones y carga **solo el catálogo de cartas** (idempotente). `web`, `worker` y `scheduler` pueden reiniciarse unas veces mientras no existan las tablas: es normal.

```bash
kubectl kustomize deploy/k8s/overlays/casa-migrate | kubectl create -f -
deploy/scripts/esperar-migracion.sh        # sale con 0 solo si las migraciones terminaron bien
kubectl -n stramers rollout status deployment/web
kubectl -n stramers rollout status deployment/reverb
kubectl -n stramers rollout status deployment/worker
kubectl -n stramers rollout status deployment/scheduler
kubectl -n stramers rollout status deployment/cloudflared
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
1. **Todos los componentes (CAP17-F01-AC02):** `kubectl -n stramers get pods`: `web`, `reverb`, `worker`, `scheduler`, `postgres-0` y los dos `cloudflared` en `Running` y `READY 1/1`.
   - Web: `kubectl -n stramers port-forward svc/web 8080:80` y `curl -i http://127.0.0.1:8080/up` devuelve `200`.
   - Reverb: `kubectl -n stramers port-forward svc/reverb 8081:8080` y `curl -i http://127.0.0.1:8081/up` devuelve `200`.
   - Trabajador y programador: `kubectl -n stramers exec deploy/scheduler -- php artisan schedule:list` lista `matches:abandon-stale` (cada hora, lo ejecuta `schedule:work`), `kubectl -n stramers logs deploy/scheduler --tail=20` no muestra errores y `kubectl -n stramers logs deploy/worker --tail=20` tampoco. Para ver de punta a punta Reverb y la cola: invita a un amigo (v0.3/04) y comprueba que la invitación llega sin recargar.
2. **Por el túnel y con Access (CAP17-F01-AC03):**
   - Desde una ventana de incógnito, `https://juego.midominio.com` te lleva primero a la pantalla de acceso de Cloudflare, no al juego.
   - Entra con un email **de la lista**: llegas al juego.
   - Con un email **que no está en la lista** no recibes código y no pasas.
   - `curl -sI https://juego.midominio.com/up` devuelve una redirección (302) a `cloudflareaccess.com`, no un `200`.
3. **Websocket por el túnel:** con la sesión iniciada, abre las herramientas del navegador (Red > WS): debe verse una conexión a `wss://juego.midominio.com/app/stramers` con estado `101 Switching Protocols` que sigue abierta. Si aparece un 403, revisa `REVERB_ALLOWED_ORIGINS` (paso 4); si un 404/502, el orden o el *Path* de las dos rutas del túnel (paso 2).
4. **Sin puertos abiertos:** desde fuera de tu red, escanea la IP pública de casa (por ejemplo, `nmap -Pn <ip>`): no debe haber puertos abiertos por esto. En el servidor, `kubectl get svc -A` no muestra ningún `NodePort` ni `LoadBalancer` de Stramers.
5. **Reinicio automático (CAP17-F01-AC06):** para cada componente, `kubectl -n stramers delete pod -l app.kubernetes.io/name=<web|reverb|worker|scheduler>` y comprueba que vuelve a estar `Ready` solo. Que k3s reinicia un componente **que deja de responder** (no solo uno que se borra) se ensaya en el entorno de prueba (paso 11, prueba B).
6. **Red (GAP-038):** `kubectl -n stramers exec deploy/web -- php -r 'var_dump(@fsockopen("1.1.1.1", 443, $e, $m, 3));'` devuelve `bool(false)`: la web no sale a Internet.

Apunta el resultado (qué comprobaste y qué viste) en el PR.

Si las sondas fallan con las políticas de red activas, `kubectl -n stramers describe pod <pod>` lo muestra; para descartarlo, `kubectl -n stramers delete networkpolicy default-deny-ingress default-deny-egress` (y vuelve a aplicar después). **Las políticas de salida (CoreDNS en `kube-system` con la etiqueta `k8s-app=kube-dns`, y el puerto 7844 de Cloudflare) no se han podido probar desde la sesión:** si un pod no resuelve nombres o `cloudflared` no conecta, es lo primero que hay que mirar (`kubectl -n stramers logs deploy/cloudflared`).

## 7. Actualizar a una versión nueva (CAP17-F01-AC05)
**Regla:** las migraciones de la versión nueva se aplican **antes** de que esa versión sirva, y si fallan **no se toca nada más**: los `Deployment` siguen con la imagen anterior y el juego sigue sirviendo. Por eso la actualización son dos pasos en este orden: (1) el `Job` `migrate` con la etiqueta nueva; (2) solo si terminó bien, cambiar la imagen de los `Deployment`.

Guarda esto como un script (`set -e`) o ejecútalo paso a paso **parando si algo falla**:

```bash
# 0. Copia de seguridad (todavía no hay copias automáticas).
kubectl -n stramers exec statefulset/postgres -- sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > stramers-$(date +%F).sql

# 1. Pon la etiqueta nueva en deploy/k8s/overlays/version/kustomization.yaml (un solo sitio).

# 2. Migraciones primero, con el código nuevo. Si el Job anterior sigue ahí, bórralo (su plantilla no se puede cambiar).
kubectl -n stramers delete job migrate --ignore-not-found
kubectl kustomize deploy/k8s/overlays/casa-migrate | kubectl create -f -
# 3. Solo si salió bien (`&&`): cambia la imagen de los Deployment. Si la migración falla, NO se ejecuta nada más
#    y la versión anterior sigue sirviendo. Pegado en una terminal, `&&` es lo que impide seguir tras un fallo.
deploy/scripts/esperar-migracion.sh \
  && kubectl apply -k deploy/k8s/overlays/casa \
  && for d in web reverb worker scheduler; do kubectl -n stramers rollout status deployment/$d || break; done
```

**Si el `Job` falla,** vuelve a poner la etiqueta anterior en `overlays/version/kustomization.yaml` (para que un `kubectl apply -k` posterior no despliegue la versión que no migró).

`esperar-migracion.sh` sale con 1 si el `Job` falla o no termina en 10 minutos y enseña sus últimos registros (`kubectl wait` no distingue un `Job` fallido de uno lento). Si falla: Postgres deshace la migración en curso (cada una va en una transacción), pero **las anteriores del mismo lote ya están aplicadas**; el código anterior sigue sirviendo y funciona mientras las migraciones ya aplicadas solo añadan cosas. Mira `kubectl -n stramers logs job/migrate`, corrige en una versión nueva y repite desde el paso 1, o restaura la copia (paso 8).

### Versiones con ventana de mantenimiento (GAP-033)
Una migración que **reescribe o abandona datos** que el código anterior sigue creando (por ejemplo, la semilla de 128 bits de v0.2.1/01 y el generador de v0.3/06, que abandonan las partidas en curso) **no puede aplicarse con el código viejo sirviendo**: crearía partidas con un estado que el motor nuevo no entiende y esos jugadores quedarían bloqueados hasta 24 h. Para esas versiones (las indica la nota de la versión) el orden es el de GAP-033 adaptado al `Job`: **cierra, migra con el código nuevo, cambia la imagen, abre**. Avisa antes a los jugadores.

```bash
# La web responde 503 a todo salvo /up (las sondas siguen funcionando) y el trabajador deja de procesar tareas:
# el modo mantenimiento está en la base de datos y lo ven todos los pods.
kubectl -n stramers exec deploy/web -- php artisan down

kubectl -n stramers delete job migrate --ignore-not-found
kubectl kustomize deploy/k8s/overlays/casa-migrate | kubectl create -f -
# Todo encadenado con `&&`: si la migración falla, ni se cambia la imagen ni se abre (sigue en `down`).
deploy/scripts/esperar-migracion.sh \
  && kubectl apply -k deploy/k8s/overlays/casa \
  && for d in web reverb worker scheduler; do kubectl -n stramers rollout status deployment/$d || break; done \
  && kubectl -n stramers exec deploy/web -- php artisan up
```

Si la migración falla dentro de la ventana, el código viejo sigue en `down` y no puede dañar nada: arregla (versión nueva) o restaura la copia, y solo entonces `php artisan up` con una versión coherente con la base. Esto difiere en una cosa de lo escrito en GAP-033 (que suponía `migrate` por `exec` tras cambiar la imagen): aquí las migraciones corren en el `Job` con el código **nuevo** y antes de cambiar la imagen, pero con la web cerrada; el efecto buscado es el mismo (nunca sirve el código viejo sobre un esquema migrado).

## 8. Marcha atrás (rollback)
- **Solo código** (la versión nueva falla y no hubo migraciones nuevas): pon la etiqueta anterior en `overlays/version/kustomization.yaml` y `kubectl apply -k deploy/k8s/overlays/casa`, o `kubectl -n stramers rollout undo deployment/web` (y lo mismo con `reverb`, `worker` y `scheduler`).
- **Con migraciones aplicadas:** no ejecutes `migrate:rollback` por costumbre: el `down()` de la semilla de 128 bits no puede devolver los valores originales. Restaura la copia del paso 7.0:
  `kubectl -n stramers exec -i statefulset/postgres -- sh -c 'psql -U "$POSTGRES_USER" "$POSTGRES_DB"' < stramers-AAAA-MM-DD.sql` sobre una base vacía (borra antes el esquema `public` o recrea la base), con la web en `down`.

## 9. Lo que NO hace esta versión
Copias de seguridad diarias y restauración probada (v0.3/03). Reiniciar el pod de Postgres conserva los datos (están en el volumen), pero **sin copia aparte un fallo del disco los pierde**. Tampoco hay más de una réplica de `reverb` ni de `scheduler` (sin Redis no pueden repartirse): si el pod de Reverb se reinicia, los navegadores se reconectan solos en unos segundos.

## 10. Resumen: qué tienes que aportar tú
| Qué | Dónde |
|---|---|
| Dominio en Cloudflare y su nombre de host | pasos 2 y 4 |
| Token del túnel y las dos rutas (`^/app/` y la web) | pasos 2 y 3 (`Secret cloudflared-token`) |
| Lista de emails autorizados en Cloudflare Access | paso 2 |
| `APP_KEY`, `DB_PASSWORD` y `REVERB_APP_SECRET` generados y guardados fuera del clúster | paso 3 |
| Visibilidad del paquete en GHCR (o token `read:packages`) | paso 1 |
| Disco libre en el servidor (10 GiB + 1 GiB de partida) y arquitectura (amd64 o ARM) | paso 0 |
| Aplicar los manifiestos y anotar en el PR lo comprobado | pasos 5 y 6 |
| Ensayar una migración rota y un componente que deja de responder en el entorno de prueba, y anotarlo en el PR | paso 11 |

## 11. Ensayo en un namespace de prueba (migración rota y sondas)
Esta prueba es la que confirma CAP17-F01-AC05 y AC06 en tu k3s. **No toca el juego real:** usa el namespace `stramers-prueba` con su propia base de datos, sin `cloudflared` (no se conecta a tu túnel) y con las versiones fijadas en `overlays/prueba` y `overlays/prueba-migrate` (no en `overlays/version`). Usa una versión que ya hayas desplegado antes como «anterior»; la «nueva» puede ser la misma.

```bash
# Preparar: Secrets propios del entorno de prueba (valores desechables, no los de producción).
kubectl create namespace stramers-prueba
kubectl -n stramers-prueba create secret generic stramers-app \
  --from-literal=APP_KEY="base64:$(openssl rand -base64 32)" --from-literal=DB_PASSWORD="$(openssl rand -hex 16)"
kubectl -n stramers-prueba create secret generic stramers-reverb --from-literal=REVERB_APP_SECRET="$(openssl rand -hex 16)"
# Si el paquete de imágenes es privado, crea también ghcr-pull en este namespace (paso 1, con -n stramers-prueba).
```

Edita las etiquetas: `overlays/prueba/kustomization.yaml` (`REEMPLAZAR-SHA-VERSION-ANTERIOR`: la versión que ya sirve) y `overlays/prueba-migrate/kustomization.yaml` (`REEMPLAZAR-SHA-VERSION-NUEVA`: la que vas a probar; para el primer arranque pon también ahí la anterior y cámbiala después). `kubectl apply -k deploy/k8s/overlays/prueba` crea el namespace con su propio Pod Security `restricted`.

**Prueba A: una migración rota deja la versión anterior sirviendo (AC05).**
```bash
kubectl apply -k deploy/k8s/overlays/prueba
kubectl -n stramers-prueba rollout status statefulset/postgres
# Versión anterior: migra con el Job y comprueba que sirve.
kubectl kustomize deploy/k8s/overlays/prueba-migrate | kubectl create -f -
NAMESPACE=stramers-prueba deploy/scripts/esperar-migracion.sh
kubectl -n stramers-prueba rollout status deployment/web

# Rompe la siguiente migración: la base «olvida» que ya creó la tabla `users`, así que repetirla falla.
kubectl -n stramers-prueba exec statefulset/postgres -- sh -c \
  'psql -U "$POSTGRES_USER" "$POSTGRES_DB" -c "DELETE FROM migrations WHERE id = (SELECT min(id) FROM migrations);"'

# Lanza otra vez el Job (con la etiqueta NUEVA en prueba-migrate): debe FALLAR.
kubectl -n stramers-prueba delete job migrate
kubectl kustomize deploy/k8s/overlays/prueba-migrate | kubectl create -f -
NAMESPACE=stramers-prueba deploy/scripts/esperar-migracion.sh ; echo "salida=$?"     # esperado: FALLO y salida=1
```
Esperado: el script sale con 1 y enseña un error de Postgres (`relation "users" already exists`); **los `Deployment` siguen con la etiqueta anterior** (`kubectl -n stramers-prueba get deploy -o wide`), `web` sigue `Ready` y, con `kubectl -n stramers-prueba port-forward svc/web 8080:80`, `curl -i http://127.0.0.1:8080/up` sigue respondiendo `200`. Anota en el PR la salida del Job y la imagen de cada `Deployment`. Este ensayo usa la imagen real y el mecanismo real (`Job` fallido, `Deployment` intactos); lo que no cubre es el contenido de una migración concreta.

**Prueba B: un componente que deja de responder se reinicia solo (AC06).** Haz que la sonda de vida de `reverb` apunte a una ruta que no existe (solo en el entorno de prueba):
```bash
kubectl -n stramers-prueba patch deployment reverb --type=json \
  -p '[{"op":"replace","path":"/spec/template/spec/containers/0/livenessProbe/httpGet/path","value":"/no-existe"}]'
kubectl -n stramers-prueba get pods -l app.kubernetes.io/name=reverb -w     # RESTARTS sube cada ~1 minuto, sin intervención
```
Esperado: `RESTARTS` aumenta solo (k3s mata y relanza el contenedor cuando la sonda de vida falla 3 veces seguidas). Repite con `web` si quieres; en `worker` y `scheduler` cambia el `command` de `livenessProbe` a `["sh","-c","exit 1"]`.

Limpieza (borra solo el entorno de prueba, con su base de datos): `kubectl delete namespace stramers-prueba`.
