---
{"scheduling": {"version": 1, "id": "v0.6/16", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 16, "tier": "S", "dependencies": [{"task": "v0.6/13", "gate": "start"}], "domains": ["CMB", "CAT"], "paths": ["resources/js/Game/sim/report.js", "docs/tech/equilibrio.md"], "hotspots": ["package.json"]}}
---
# Unidad v0.6/16: El informe de equilibrio compara la partida con y sin escenarios

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-16-informe-con-y-sin-escenarios`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/13](13-ia-juega-escenarios.md) (start).

## Qué construir
El informe de equilibrio se puede ejecutar con y sin escenarios y añade la duración media, el porcentaje de partidas con algún escenario y cuántas veces se echa por partida. Su resultado es el primer criterio de OQ-026.

## Alcance y camino
Simulación y documentación técnica.

## Dominios afectados
CMB (Combate), CAT (Catálogo). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/sim/report.js`: --stage on|off y las métricas nuevas (existente)
- `docs/tech/equilibrio.md`: informe con y sin escenarios (existente)

## Criterios de aceptación
- **CAP19-F04-AC02:** Dado el informe de equilibrio, cuando se ejecuta con y sin el experimento, entonces muestra para las dos versiones:
  - la tasa de victorias de quien empieza y la de cada carta;
  - la duración media de la partida;
  - el porcentaje de partidas en que se juega algún escenario;
  - el número medio de veces que se echa un escenario por partida.

## Contratos de implementación
La misma semilla da el mismo informe en las dos versiones.

## Ajustes y glosario
Informe de equilibrio, Escenario.

## Diseño
No aplica.

## Relaciones y prerrequisitos
OQ-013 (rangos) y OQ-026 (criterios para quedarse).

## Primer checkpoint
Falla primero `CAP19_F04_AC02 el informe con --stage on incluye las métricas de escenario`.

## Definition of Done
- [ ] CAP19_F04_AC02 el informe con y sin escenarios es reproducible e incluye las métricas nuevas (Vitest con pocas partidas)
- [ ] `docs/tech/equilibrio.md` con los dos informes de 4000 partidas
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Ajustar valores (si hace falta, unidad nueva con aprobación de la persona responsable).
