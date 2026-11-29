---
{"scheduling": {"version": 1, "id": "v0.2/06", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 6, "tier": "M", "dependencies": [{"task": "v0.2/05", "gate": "start"}], "domains": ["CMB"], "paths": ["resources/js/Game/ai/", "resources/js/Game/sim/simulate.js", "resources/js/Game/ai/__tests__/"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.2/06: La IA Fácil gana claramente menos que la Normal y la Difícil claramente más

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-06-ia-facil-y-dificil`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/05](05-elegir-dificultad.md) (start).

## Qué construir
Las estrategias Fácil y Difícil, deterministas con la semilla, y la simulación que lo demuestra.

## Alcance y camino
Solo la IA y la simulación.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ai/`: estrategias easy y hard (existente)
- `resources/js/Game/sim/simulate.js`: enfrentar dificultades (existente)
- `resources/js/Game/ai/__tests__/`: tests (existente)

## Criterios de aceptación
- **CAP12-F01-AC03:** Dada una simulación de 2000 partidas contra la IA Normal, entonces la IA Fácil gana al menos 10 puntos porcentuales menos que la Normal y la Difícil gana al menos 10 más. Las reglas y las cartas son las mismas en todas las dificultades: solo cambian las decisiones de la IA.

## Contratos de implementación
Ninguna estrategia usa `Math.random`: todo el azar sale del generador del estado. Un turno completo de la IA Difícil cabe en el tiempo máximo por acción de OT-007 (medido en Node, menos de 1 s).

## Ajustes y glosario
Dificultad, IA, Informe de equilibrio.

## Diseño
No aplica.

## Relaciones y prerrequisitos
**OQ-012 (comportamiento).** Sin resolver, se usa el defecto A y se anota como GAP.

## Primer checkpoint
Falla primero `CAP12_F01_AC03 fácil gana 10 puntos menos que normal`.

## Definition of Done
- [ ] CAP12_F01_AC03 en 2000 partidas contra Normal, Fácil gana al menos 10 puntos menos y Difícil al menos 10 más (Vitest, semilla fija)
- [ ] CAP12_F01_AC03 las tres dificultades son deterministas con la misma semilla
- [ ] Turno de la IA Difícil por debajo de 1 s en Node
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: algoritmo nuevo acotado a la IA.

## Fuera de alcance
Más de tres niveles.
