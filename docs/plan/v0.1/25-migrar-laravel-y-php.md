---
{"scheduling": {"version": 1, "id": "v0.1/25", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [{"task": "v0.1/00", "gate": "start"}], "domains": ["PLT"], "paths": ["composer.json", "composer.lock", "package.json", "package-lock.json", ".github/workflows/ci.yml", "config/", "bootstrap/", "app/", "routes/", "tests/", "docs/process/laravel-profile.md", "docs/tech/adr/ADR-0001-base-v3-laravel-inertia.md"], "hotspots": ["composer.json", "composer.lock", "package-lock.json", ".github/workflows/"]}}
---
# Unidad v0.1/25: La base pasa a la última versión mayor estable de Laravel y a PHP 8.5

## Identidad y resultado
- **Tipo:** chore. **Rama:** `chore/v0.1-25-migrar-laravel-y-php`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/00](00-ci-base.md) (start). La CI es la red de seguridad de la migración.
- **Orden:** se hace justo después de v0.1/00 y antes de v0.1/01 (que pasa a depender de esta). El id 25 es solo un identificador estable: los ids no se renumeran.

## Qué construir
Subir la base V3 a la última versión mayor estable de Laravel y a PHP 8.5, sin cambiar comportamiento. Al terminar, `main` conserva exactamente lo que hacía: registro, perfil, tokens y tests de Jetstream en verde. Las versiones concretas se fijan al empezar, mirando las que admiten juntas Laravel, Jetstream, Inertia y Sanctum, y se anotan en el informe.

## Alcance y camino
- `composer.json`: Laravel, Jetstream, Inertia, Sanctum y demás dependencias a las versiones compatibles. `php` pasa al mínimo que exija el Laravel elegido. PHP 8.5 es el objetivo de la CI, no un requisito de `composer.json` si el Laravel elegido admite versiones anteriores.
- Aplicar la guía oficial de actualización de Laravel entre versiones (estructura de `bootstrap/`, `config/` y cambios de API), solo lo imprescindible.
- `package.json`: solo si Inertia o Vite lo exigen para compilar.
- CI: matriz con PHP 8.5 (y la versión mínima soportada si es distinta).
- Perfil y ADR: actualizar versiones y requisitos en `docs/process/laravel-profile.md` y anotar la decisión en el ADR-0001.
Sin funcionalidad nueva ni refactors.

## Dominios afectados
PLT (Plataforma). Es un cambio transversal: antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `composer.json` y `composer.lock`: versiones (existente)
- `package.json` y `package-lock.json`: solo si hace falta (existente)
- `.github/workflows/ci.yml`: versión de PHP de la matriz (existente, creada en v0.1/00)
- `config/`, `bootstrap/`, `app/`, `routes/`, `tests/`: solo lo que exija la guía de actualización (existente)
- `docs/process/laravel-profile.md`: versiones y requisitos (existente)
- `docs/tech/adr/ADR-0001-base-v3-laravel-inertia.md`: nota de versión (existente)

## Criterios de aceptación
- Ninguno: unidad técnica de plataforma.

## Contratos de implementación
- El comportamiento observable no cambia: los 24 tests actuales siguen pasando sin modificarlos ni omitirlos.
- Si Jetstream, Inertia o Sanctum no admiten aún el Laravel más nuevo, se elige la última mayor que admitan todos y se anota el motivo. No se sustituye ninguno de ellos.
- No se edita ninguna migración ya fusionada.

## Ajustes y glosario
—

## Diseño
No aplica: no hay interfaz.

## Relaciones y prerrequisitos
ADR-0001 (la base V3 sigue siendo la base; esta unidad cambia su versión, no su decisión). OQ-009 (borrado de cuenta de Jetstream) no cambia. Cualquier hueco va a `docs/spec/SPEC-GAPS.md`.

## Primer checkpoint
Con las dependencias nuevas, la CI falla (o `php artisan test` falla) por los cambios de versión; se corrigen hasta volver a verde con los mismos 24 tests.

## Definition of Done
- [ ] `composer install`, `./vendor/bin/pint --test`, `php artisan test` y `npm run build` en verde, con los mismos tests que antes
- [ ] `php artisan migrate:fresh --seed` funciona
- [ ] La CI corre con PHP 8.5 y pasa
- [ ] `docs/process/laravel-profile.md` y el ADR-0001 reflejan las versiones reales
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. Contrato compartido por todas las unidades siguientes y de tamaño potencialmente grande (cambios transversales de versión). El revisor A revisa siempre.

## Fuera de alcance
Funcionalidad nueva, refactors, migrar de Jetstream/Inertia a otra pila, despliegue y cambio de base de datos.
