---
{"scheduling": {"version": 1, "id": "v0.3/06", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 6, "tier": "L", "dependencies": [{"task": "v0.2.1/02", "gate": "start"}], "domains": ["CMB"], "paths": ["resources/js/Game/engine/state.js", "resources/js/Game/server/cli.js", "app/Services/MatchService.php", "resources/js/Game/engine/__tests__/", "tests/Feature/Match/FriendMatchEngineTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.3/06: El motor admite dos jugadores humanos y cada uno solo puede actuar en su turno

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-06-motor-con-dos-humanos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2.1/02](../v0.2.1/) (start).

## Qué construir
`createMatch` acepta dos canales humanos y `MatchService` sabe qué canal es cada jugador. Las acciones solo se aceptan del jugador en turno, y cada uno recibe su propio estado visible.

## Alcance y camino
Motor, servidor y tests. La partida contra la IA no cambia: las partidas grabadas siguen dando lo mismo.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/engine/state.js`: createMatch con humans y dos mazos (existente)
- `resources/js/Game/server/cli.js`: canal del jugador que actúa (existente)
- `app/Services/MatchService.php`: canal según el jugador y rechazo fuera de turno (existente)
- `resources/js/Game/engine/__tests__/`: tests (existente)
- `tests/Feature/Match/FriendMatchEngineTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP18-F02-AC01:** Dada una partida entre amigos, entonces cada jugador solo ve su propia mano y lo visible de la mesa. Nunca ve la mano del rival, el orden de ningún mazo ni la semilla.
- **CAP18-F02-AC03:** Dado un jugador al que no le toca, cuando intenta actuar, entonces la acción se rechaza y la partida no cambia.

## Contratos de implementación
`createMatch({ cards, decks, humans, seed })`, compatible hacia atrás con `{ playerDeck, aiDeck }`. Una acción fuera de turno devuelve 409 `not_your_turn`.

## Ajustes y glosario
Partida entre amigos, Estado visible, Canal.

## Diseño
No aplica.

## Relaciones y prerrequisitos
ADR-0008.

## Primer checkpoint
Falla primero `CAP18_F02_AC03 accion del canal que no tiene el turno se rechaza` (Vitest).

## Definition of Done
- [ ] CAP18_F02_AC01 viewFor de cada canal no contiene la mano del otro ni el orden de mazos (Vitest, para los dos canales)
- [ ] test_CAP18_F02_AC03_fuera_de_turno_409_sin_cambios (Node real)
- [ ] CAP12_F01_AC02 y CAP08_F01_AC04 siguen en verde
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: cambia la interfaz pública del motor (servidor, IA y simulación).

## Fuera de alcance
Tiempo real (v0.3/07).
