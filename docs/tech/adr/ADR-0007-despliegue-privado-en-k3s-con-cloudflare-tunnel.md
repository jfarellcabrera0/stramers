# ADR-0007: Despliegue privado en el k3s de casa, publicado con Cloudflare Tunnel

- **Estado:** aceptado (2026-11-30, por la persona responsable del proyecto, en sesión).
- **Fecha:** 2026-11-30

## Contexto
v0.3 necesita un entorno para jugar entre amigos. La app necesita:
- PHP y Node (el motor se lanza en cada acción, ADR-0006);
- un proceso siempre encendido para el websocket (Laravel Reverb, ADR-0008);
- un trabajador de colas (tiempos de turno);
- las tareas programadas (abandono de partidas);
- una base de datos con copias de seguridad.

La persona responsable tiene un servidor en casa con **k3s** y prefiere publicarlo con **Cloudflare Tunnel**, para migrar a un VPS si el juego crece.

Se descartaron:
- **Vercel:** no mantiene procesos encendidos ni websockets, el disco es efímero y PHP no está soportado de serie.
- **Un VPS desde el principio:** coste fijo y, de momento, innecesario.

OQ-008 sigue vigente: con nombres de creadores reales, el juego es **solo para uso privado**.

## Decisión
1. **Una sola imagen de contenedor** (`ghcr.io/jfarellcabrera0/stramers:<sha>`) con PHP 8.5, Node 22 y la interfaz ya compilada. La construye y publica la CI en cada fusión a `main`. Cada componente es la misma imagen con otro comando:
   - `web`: servidor HTTP;
   - `reverb`: `php artisan reverb:start`;
   - `worker`: `php artisan queue:work`;
   - `scheduler`: `php artisan schedule:work`.
2. **Manifiestos en `deploy/k8s/`** con Kustomize:
   - `Deployment`s de `web`, `reverb`, `worker` y `scheduler`;
   - `StatefulSet` de **PostgreSQL** (SQLite no sirve con varios pods que escriben a la vez) con su volumen;
   - `Deployment` de `cloudflared` (el túnel);
   - un `Job` de migraciones por versión;
   - un `CronJob` de copias de seguridad.

   Sin `Ingress` ni puertos abiertos: `cloudflared` llega a los `Service` internos.
3. **Secretos fuera del repositorio:** `APP_KEY`, contraseñas de base de datos, claves de Reverb y el token del túnel. La guía `deploy/README.md` dice cómo crearlos con `kubectl create secret`.
4. **Acceso privado:** por defecto, el túnel va detrás de **Cloudflare Access**, con una lista de emails autorizados (OQ-017). Así se cumple OQ-008 aunque la URL sea pública.
5. **Copias de seguridad:** `pg_dump` diario con 14 días de retención en un volumen aparte, y un procedimiento de restauración documentado y probado (OT-009).
6. **Despliegue manual.** La sesión nunca despliega (`CLAUDE.md`): la persona responsable aplica `kubectl apply -k deploy/k8s/overlays/casa` con la etiqueta de imagen nueva. Automatizarlo (por ejemplo, con Argo CD) queda para más adelante.

## Consecuencias
- **Coste cero en infraestructura**, pero la disponibilidad depende de la casa (luz, conexión). Es aceptable para jugar entre amigos.
- **Migrar a un VPS** es levantar la misma imagen con los mismos manifiestos en otro k3s, o con un `docker compose` equivalente.
- **Postgres pasa a ser la base de producción** (cierra OT-004 para producción). Desarrollo y tests siguen en SQLite, y la CI añade un trabajo de tests contra Postgres para no tener sorpresas.
- **Cloudflare Tunnel admite websockets**, así que Reverb funciona sin configuración extra en Cloudflare.
