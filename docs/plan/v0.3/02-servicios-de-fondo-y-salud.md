---
{"scheduling": {"version": 1, "id": "v0.3/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [{"task": "v0.3/01", "gate": "start"}], "domains": ["PLT"], "paths": ["deploy/k8s/base/", "deploy/README.md", "config/reverb.php", "composer.json"], "hotspots": ["composer.json", "composer.lock", "deploy/"]}}
---
# Unidad v0.3/02: Websocket, colas, tareas programadas y migraciones funcionan en el clúster con reinicio automático

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-02-servicios-de-fondo-y-salud`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/01](01-tracer-despliegue.md) (start).

## Qué construir
Los componentes que faltan: Reverb, el trabajador de colas, las tareas programadas (abandono de partidas de v0.2/03), el `Job` de migraciones por versión y las comprobaciones de salud de todos.

## Alcance y camino
Manifiestos, guía y la instalación de Reverb en la app (sin canales todavía). La sesión no aplica nada al clúster: la verificación en el k3s de casa la hace la persona responsable siguiendo `deploy/README.md` y anota el resultado en el PR.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `deploy/k8s/base/`: Deployments reverb, worker y scheduler; Job migrate; probes (existente)
- `deploy/README.md`: actualizar versión con migraciones primero (existente)
- `config/reverb.php`: Reverb instalado y configurado por variables (planificada)
- `composer.json`: laravel/reverb (existente)

## Criterios de aceptación
- **CAP17-F01-AC02:** Dado un clúster k3s, cuando la persona responsable aplica los manifiestos de `deploy/k8s` siguiendo `deploy/README.md`, entonces quedan funcionando la web, el websocket, el trabajador de colas, las tareas programadas, la base de datos y el túnel. Ningún secreto está en el repositorio.
- **CAP17-F01-AC05:** Dada una versión nueva, entonces sus migraciones se aplican antes de que empiece a servir. Si fallan, sigue sirviendo la versión anterior.
- **CAP17-F01-AC06:** Dado un componente que deja de responder a su comprobación de salud, entonces k3s lo reinicia sin intervención manual.

## Contratos de implementación
Orden de actualización en la guía: (1) `Job` de migraciones con la etiqueta nueva; (2) si termina bien, se cambia la imagen de los `Deployment`. Probes: `web` con `/up`; `reverb` por TCP; `worker` y `scheduler` por comando.

## Ajustes y glosario
Despliegue privado.

## Diseño
No aplica.

## Relaciones y prerrequisitos
ADR-0007, ADR-0008 (Reverb).

## Primer checkpoint
Falla primero la validación de la CI que exige probes en todos los `Deployment` (una comprobación con `kubeconform` y una regla simple con `yq`).

## Definition of Done
- [ ] CAP17_F01_AC02 todos los componentes definidos y validados en la CI; la persona responsable confirma en el PR que arrancan
- [ ] CAP17_F01_AC05 un `Job` de migraciones que falla deja la versión anterior sirviendo (probado por la persona responsable con una migración rota en un namespace de prueba, según la guía)
- [ ] CAP17_F01_AC06 todos los `Deployment` tienen liveness y readiness
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Copias de seguridad (v0.3/03).
