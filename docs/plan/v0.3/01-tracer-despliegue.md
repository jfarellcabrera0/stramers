---
{"scheduling": {"version": 1, "id": "v0.3/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [{"task": "v0.2.1/01", "gate": "integration"}], "domains": ["PLT"], "paths": ["deploy/Dockerfile", ".github/workflows/image.yml", "deploy/k8s/base/", "deploy/k8s/overlays/casa/", "deploy/README.md", "config/database.php", ".github/workflows/ci.yml"], "hotspots": [".github/workflows/", "composer.json"]}}
---
# Unidad v0.3/01: Tracer: la imagen se publica sola y la web responde en el dominio a través del túnel

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-01-tracer-despliegue`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2.1/01](../v0.2.1/) (integration).

## Qué construir
Fontanería mínima de punta a punta: la CI publica la imagen y los manifiestos base levantan la web con Postgres detrás de Cloudflare Tunnel (y Cloudflare Access según OQ-017). Aún sin websocket, colas, tareas programadas ni copias de seguridad.

## Alcance y camino
Imagen, CI y manifiestos. La sesión no aplica nada al clúster: la verificación en el k3s de casa la hace la persona responsable siguiendo `deploy/README.md` y anota el resultado en el PR.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `deploy/Dockerfile`: imagen única PHP 8.5 + Node 22 + interfaz compilada (planificada)
- `.github/workflows/image.yml`: construir y publicar en GHCR al fusionar en main (planificada)
- `deploy/k8s/base/`: web, postgres, cloudflared, Services y ConfigMap (planificada)
- `deploy/k8s/overlays/casa/`: etiqueta de imagen y dominio (planificada)
- `deploy/README.md`: instalación paso a paso y secretos (planificada)
- `config/database.php`: Postgres por variables de entorno (ya soportado) (existente)
- `.github/workflows/ci.yml`: trabajo de tests contra Postgres (existente)

## Criterios de aceptación
- **CAP17-F01-AC01:** Dada una fusión en `main` con la CI en verde, entonces la CI construye y publica en GHCR una imagen de contenedor etiquetada con el commit, que incluye la interfaz compilada, PHP y Node.
- **CAP17-F01-AC03:** Dado el despliegue, entonces solo se llega al juego a través de Cloudflare Tunnel (sin puertos abiertos en casa) y solo pueden entrar las personas autorizadas según OQ-017.

## Contratos de implementación
La imagen no lleva secretos ni `.env`: todo llega por variables de entorno desde un `Secret` y un `ConfigMap`. `APP_ENV=production` y `APP_DEBUG=false`. Los manifiestos se validan en la CI con `kubeconform` y la imagen se arranca en la CI con `docker run` para comprobar `/up`.

## Ajustes y glosario
Despliegue privado.

## Diseño
No aplica.

## Relaciones y prerrequisitos
ADR-0007 (aceptado), OQ-017 (resuelta: Cloudflare Access con lista de emails), OQ-008 (uso privado), OT-009 (resuelta).

## Primer checkpoint
Falla primero el trabajo de la CI que arranca la imagen y pide `/up`, porque no existe la imagen.

## Definition of Done
- [ ] CAP17_F01_AC01 la CI publica `ghcr.io/jfarellcabrera0/stramers:<sha>` al fusionar (comprobado en el PR con una ejecución manual)
- [ ] CAP17_F01_AC01 la imagen arranca en la CI y `/up` responde 200
- [ ] Los manifiestos pasan `kubeconform`
- [ ] La suite de PHP pasa también contra Postgres en la CI
- [ ] CAP17_F01_AC03 la guía cubre el túnel y Cloudflare Access; la persona responsable confirma en el PR que la web solo responde a través del túnel y para emails autorizados
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: infraestructura nueva y autenticación delante de la app.

## Fuera de alcance
Reverb, colas, tareas programadas, migraciones automáticas y copias de seguridad.
