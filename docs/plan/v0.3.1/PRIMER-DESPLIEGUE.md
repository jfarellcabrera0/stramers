# Lista de comprobación: primer despliegue en casa

**Para la persona responsable.** Una sesión nunca despliega (`CLAUDE.md`, ADR-0007). Esta lista no repite la guía: dice qué sección de `deploy/README.md` seguir y qué comprobar en cada paso. Al terminar, pega el resultado en un PR de documentación o en un comentario, y así se cierran GAP-044 y GAP-045 y se confirman los ACs de CAP17 que solo se pueden ver en el clúster.

## Antes de empezar
- [ ] Un dominio en Cloudflare y acceso a Zero Trust (plan gratuito).
- [ ] La lista de emails autorizados (OQ-017).
- [ ] La imagen del último `main` publicada en GHCR (la CI «Imagen» en verde).
- [ ] Espacio libre en el k3s para Postgres y las copias de seguridad (`deploy/README.md`, sección 12.2).

## Montaje
1. [ ] **Imagen:** si el paquete es privado, el secreto de descarga (sección 1).
2. [ ] **Túnel y Cloudflare Access** (sección 2). Comprueba que:
   - el túnel enruta `^/app/` a `reverb:8080` y el resto a `web:80` (GAP-045);
   - la ruta `/apps/` **no** se publica.
3. [ ] **Secretos** (sección 3): `APP_KEY`, contraseña de Postgres, `REVERB_APP_SECRET` y token del túnel. Ninguno debe acabar en el repositorio.
4. [ ] **Etiqueta de la imagen y dominio** (sección 4).
5. [ ] **Primer despliegue y administrador** (sección 5).

## Comprobaciones
- [ ] **CAP17-F01-AC02:** `kubectl get pods -n stramers` muestra `web`, `reverb`, `worker`, `scheduler`, `postgres` y `cloudflared` en `Running`/`Ready`.
- [ ] **CAP17-F01-AC03:**
  - desde una red de fuera, el dominio pide primero el inicio de sesión de Cloudflare Access;
  - un email que no está en la lista no entra;
  - en el router de casa no hay ningún puerto abierto.
- [ ] **GAP-045 (websocket por el túnel):** con dos cuentas en dos navegadores, una invita a la otra y la invitación aparece al momento. En las herramientas del navegador, la conexión `wss://<dominio>/app/...` está abierta.
- [ ] **Partida entre amigos de punta a punta:**
  - aceptar la invitación;
  - jugar unos turnos y ver la jugada del rival paso a paso;
  - dejar que se agote un turno (75 s, con cuenta atrás);
  - cerrar una pestaña y volver antes de 2 minutos.
- [ ] **CAP18-F02-AC08 y GAP-065:** a mitad de una partida entre amigos, para Reverb (`kubectl scale deploy/reverb --replicas=0 -n stramers`), juega una acción con uno y comprueba que el otro se pone al día en 10 s como máximo. Después vuelve a poner `--replicas=1`.
- [ ] **CAP17-F01-AC06:** borra el pod `web` (`kubectl delete pod -l app=web -n stramers`) y comprueba que vuelve solo. Repítelo con `reverb`.
- [ ] **CAP17-F01-AC05 y GAP-044:** ensayo de migración rota en el namespace de prueba (sección 11). La migración debe fallar y la versión anterior debe seguir sirviendo.
- [ ] **CAP17-F01-AC04:** al día siguiente hay una copia `stramers-AAAAMMDD.sql.gz`, y una restauración en una base nueva funciona (secciones 12.1 y 12.3).
- [ ] **Actualizar a otra versión** siguiendo la sección 7 (primero la copia, después las migraciones y por último las imágenes).

## Si algo falla
Apunta qué paso, el mensaje de error y la salida de `kubectl get pods,events -n stramers`. Cada fallo se convierte en una unidad de arreglo.
