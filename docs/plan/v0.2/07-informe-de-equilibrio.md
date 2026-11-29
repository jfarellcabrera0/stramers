---
{"scheduling": {"version": 1, "id": "v0.2/07", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 7, "tier": "S", "dependencies": [], "domains": ["CMB", "CAT"], "paths": ["resources/js/Game/sim/report.js", "package.json", "docs/tech/equilibrio.md"], "hotspots": ["package.json"]}}
---
# Unidad v0.2/07: Un comando genera el informe de equilibrio reproducible

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-07-informe-de-equilibrio`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
`npm run sim:report -- --games 4000 --seed 1` imprime y guarda en `docs/tech/equilibrio.md` la tasa de victorias de quien empieza y la de cada carta obtenible (en el mazo y jugada) sobre el catálogo sembrado (`database/data/cartas.json`).

## Alcance y camino
Simulación y documentación técnica.

## Dominios afectados
CMB (Combate), CAT (Catálogo). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/sim/report.js`: informe por carta y de quien empieza (planificada)
- `package.json`: script `sim:report` (existente)
- `docs/tech/equilibrio.md`: último informe generado y cómo leerlo (planificada)

## Criterios de aceptación
- **CAP12-F02-AC01:** Dado el repositorio, cuando se ejecuta el informe de equilibrio, entonces genera de forma reproducible (con semilla) la tasa de victorias de quien empieza y la de cada carta obtenible (en el mazo y jugada) en 4000 partidas Normal contra Normal.

## Contratos de implementación
La misma semilla da el mismo informe. Para no necesitar el servidor, lee el catálogo de `database/data/cartas.json`.

## Ajustes y glosario
Informe de equilibrio.

## Diseño
No aplica.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `CAP12_F02_AC01 el informe con la misma semilla es idéntico`.

## Definition of Done
- [ ] CAP12_F02_AC01 el informe con la misma semilla es idéntico y cubre todas las cartas obtenibles (Vitest, con pocas partidas)
- [ ] `docs/tech/equilibrio.md` con el informe de 4000 partidas del catálogo actual
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S: herramienta pequeña sin contrato compartido.

## Fuera de alcance
Cambiar cartas (v0.2/08).
