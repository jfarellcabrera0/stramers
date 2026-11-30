---
{"scheduling": {"version": 1, "id": "v0.3/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [{"task": "v0.3/01", "gate": "start"}], "domains": ["PLT"], "paths": ["deploy/k8s/base/backup-cronjob.yaml", "deploy/README.md"], "hotspots": ["deploy/"]}}
---
# Unidad v0.3/03: Copia diaria de la base de datos con 14 días de retención y restauración probada

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-03-copias-de-seguridad`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/01](01-tracer-despliegue.md) (start).

## Qué construir
`CronJob` diario de `pg_dump` en un volumen aparte, que borra las copias de más de 14 días, y una guía de restauración.

## Alcance y camino
Manifiesto y guía. La sesión no aplica nada al clúster: la verificación en el k3s de casa la hace la persona responsable siguiendo `deploy/README.md` y anota el resultado en el PR.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `deploy/k8s/base/backup-cronjob.yaml`: pg_dump diario y retención (planificada)
- `deploy/README.md`: restaurar una copia paso a paso (existente)

## Criterios de aceptación
- **CAP17-F01-AC04:** Dado el despliegue, entonces cada día se hace una copia de seguridad de la base de datos, se conservan las de los últimos 14 días y existe un procedimiento de restauración documentado y probado.

## Contratos de implementación
Nombre de fichero `stramers-AAAAMMDD.sql.gz`. La guía incluye cómo sacar las copias de casa (opcional, lo configura la persona responsable).

## Ajustes y glosario
Despliegue privado.

## Diseño
No aplica.

## Relaciones y prerrequisitos
OT-009.

## Primer checkpoint
Falla primero la prueba de la CI que ejecuta el script de copia contra el Postgres de servicio y comprueba que el fichero se restaura.

## Definition of Done
- [ ] CAP17_F01_AC04 la CI hace una copia del Postgres de pruebas, la restaura en otra base y compara el número de filas
- [ ] CAP17_F01_AC04 la retención borra las de más de 14 días (script probado en la CI con ficheros falsos)
- [ ] La persona responsable restaura una copia real siguiendo la guía y lo anota en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Copias fuera de casa automatizadas.
