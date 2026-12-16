---
{"scheduling": {"version": 1, "id": "v0.6/13", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 13, "tier": "M", "dependencies": [{"task": "v0.6/12", "gate": "start"}], "domains": ["CMB"], "paths": ["resources/js/Game/ai/", "resources/js/Game/ai/__tests__/"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.6/13: La IA juega escenarios y decide cuándo echar el del rival

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-13-ia-juega-escenarios`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/12](12-lugares-y-escenarios-nuevos.md) (start).

## Qué construir
La IA puntúa los escenarios por su efecto para ella, más lo que le quita al rival al echar el suyo, y los juega en las tres dificultades.

## Alcance y camino
Solo la IA.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ai/`: valorar y jugar escenarios en las tres dificultades (existente)
- `resources/js/Game/ai/__tests__/`: tests (existente)

## Criterios de aceptación
- **CAP19-F04-AC01:** Dado el experimento activado, entonces la IA en sus tres dificultades sabe jugar escenarios y decide cuándo echar el del rival.

## Contratos de implementación
Normal, Fácil y Difícil comparten la valoración; Fácil sigue jugando al azar la mitad de las veces (OQ-012). Con el interruptor apagado, la IA no cambia: las partidas grabadas siguen iguales.

## Ajustes y glosario
Escenario, IA, Dificultad.

## Diseño
No aplica.

## Relaciones y prerrequisitos
OQ-012, GAP-024.

## Primer checkpoint
Falla primero `CAP19_F04_AC01 la IA echa un escenario del rival que le perjudica cuando tiene uno en mano`.

## Definition of Done
- [ ] CAP19_F04_AC01 la IA juega un escenario cuando no hay ninguno y le conviene (Vitest)
- [ ] CAP19_F04_AC01 la IA echa un escenario del rival que le perjudica (Vitest)
- [ ] CAP12_F01_AC03 (Fácil y Difícil frente a Normal) sigue cumpliéndose con el interruptor encendido
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Ajustar valores de cartas.
