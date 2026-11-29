---
{"scheduling": {"version": 1, "id": "v0.1/00", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 0, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": [".github/workflows/ci.yml"], "hotspots": [".github/workflows/"]}}
---
# Unidad v0.1/00: La CI valida formato, tests y compilación en cada PR

## Identidad y resultado
- **Tipo:** chore. **Rama:** `chore/v0.1-00-ci-base`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Un workflow de GitHub Actions que, en cada push y en cada PR contra `main`, ejecuta `composer install`, `./vendor/bin/pint --test`, `php artisan test` (SQLite) y `npm ci && npm run build`. Si cualquiera de estos pasos falla, el check queda en rojo.

## Alcance y camino
Solo la infraestructura de CI. No cambia código de la aplicación. Si Pint encuentra fallos de formato en el código heredado de Jetstream, se arreglan en esta misma unidad con `./vendor/bin/pint`, y solo eso.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `.github/workflows/ci.yml`: pipeline de CI (planificada)

## Criterios de aceptación
- Ninguno: unidad técnica de proceso (CI).

## Contratos de implementación
Nombre del job: `ci`. Matriz: PHP 8.3 y Node 22. Caché de Composer y npm.

## Ajustes y glosario
—

## Diseño
No aplica: no hay interfaz.

## Relaciones y prerrequisitos
Verifica los comandos de `docs/process/laravel-profile.md`, que nadie ha ejecutado todavía. Si alguno no funciona, corrige el perfil en esta misma unidad (es documentación de proceso, no spec).

## Primer checkpoint
Un PR con un test que falla a propósito deja el check en rojo. Después se quita el test y el check pasa a verde.

## Definition of Done
- [ ] El workflow se ejecuta en PR y está en verde sobre `main`
- [ ] Comprobado que un test roto pone la CI en rojo (en un commit temporal que no se fusiona)
- [ ] El perfil `docs/process/laravel-profile.md` refleja los comandos reales

## Tamaño y planificación
Tier **S**. Pequeña, sin contrato compartido y sin señal L.

## Fuera de alcance
Despliegue, cobertura mínima y Vitest (llega en v0.1/16).
