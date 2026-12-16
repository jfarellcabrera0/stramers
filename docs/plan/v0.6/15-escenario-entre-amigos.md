---
{"scheduling": {"version": 1, "id": "v0.6/15", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 15, "tier": "M", "dependencies": [{"task": "v0.6/12", "gate": "start"}], "domains": ["CMB"], "paths": ["resources/js/Game/engine/view.js", "app/Events/MatchAdvanced.php", "tests/Feature/Match/FriendStageTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.6/15: El escenario funciona igual en las partidas entre amigos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-15-escenario-entre-amigos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/12](12-lugares-y-escenarios-nuevos.md) (start).

## Qué construir
En una partida entre amigos, cada jugador ve el escenario, su dueño («tuyo» o «del rival») y su efecto, también cuando lo echa el otro.

## Alcance y camino
Motor y tiempo real.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/engine/view.js`: stage visible para los dos canales (existente)
- `app/Events/MatchAdvanced.php`: stageSet en los steps del rival (existente)
- `tests/Feature/Match/FriendStageTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP19-F01-AC07:** Dada una partida entre amigos con el experimento activado, entonces el escenario funciona igual y cada jugador ve su dueño y su efecto.

## Contratos de implementación
`stage` no es información oculta: va igual a los dos canales. «Tuyo» se calcula a partir del canal del receptor.

## Ajustes y glosario
Escenario, Partida entre amigos.

## Diseño
Igual que contra la IA.

## Relaciones y prerrequisitos
ADR-0008.

## Primer checkpoint
Falla primero `test_CAP19_F01_AC07_el_rival_ve_el_escenario_que_juega_el_otro`.

## Definition of Done
- [ ] test_CAP19_F01_AC07_el_rival_ve_el_escenario_y_su_dueno (Node real, dos canales)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Elegir el interruptor al invitar (OQ-023, opción B).
