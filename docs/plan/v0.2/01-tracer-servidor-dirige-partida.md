---
{"scheduling": {"version": 1, "id": "v0.2/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["database/migrations/*_add_server_state_to_matches_table.php", "app/Enums/MatchStatus.php", "app/Models/GameMatch.php", "app/Services/MatchEngine.php", "app/Services/MatchService.php", "resources/js/Game/server/cli.js", "resources/js/Game/engine/view.js", "app/Http/Controllers/MatchController.php", "resources/js/Game/ui/useMatch.js", "routes/web.php", "tests/Feature/Match/ServerMatchTest.php"], "hotspots": ["database/migrations/", "routes/web.php", "resources/js/Game/"]}}
---
# Unidad v0.2/01: Tracer: «Jugar» crea la partida en el servidor y pasar turno lo resuelve el servidor

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-01-tracer-servidor-dirige-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Fontanería de punta a punta de ADR-0006 con la acción más sencilla. «Jugar» crea la partida en el servidor, que guarda su estado. La pantalla de partida se pinta a partir del estado visible, sin semilla. «Pasar turno» va al servidor, que juega el turno de la IA y devuelve los eventos, que el navegador anima como hoy. Jugar cartas y atacar siguen desactivados hasta v0.2/02: el tracer solo demuestra el camino completo.

## Alcance y camino
Base de datos, servicios, script de Node, funciones de estado visible del motor, controlador y el arranque del navegador. La dificultad se guarda siempre como `normal` hasta v0.2/05. La pantalla de fin no cambia. Las partidas de v0.1 ya registradas se migran a `finished`.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_server_state_to_matches_table.php`: status, difficulty, catalog_snapshot, state, seq, last_response, stats, finished_at; result y turns null (planificada)
- `app/Enums/MatchStatus.php`: started/finished/abandoned (planificada)
- `app/Models/GameMatch.php`: estados y casts (existente)
- `app/Services/MatchEngine.php`: ejecuta Node (create/act) con límite de tiempo (planificada)
- `app/Services/MatchService.php`: iniciar y aplicar acción con bloqueo y seq (planificada)
- `resources/js/Game/server/cli.js`: motor en el servidor: stdin a stdout (planificada)
- `resources/js/Game/engine/view.js`: viewFor, filterEvents y legalActionsFor (planificada)
- `app/Http/Controllers/MatchController.php`: POST /partidas, GET /partidas/{match}, POST /partidas/{match}/acciones (existente)
- `resources/js/Game/ui/useMatch.js`: cliente fino: pinta view y anima events (existente)
- `routes/web.php`: rutas nuevas; sale el POST /partidas de v0.1 con result (existente)
- `tests/Feature/Match/ServerMatchTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP11-F01-AC01:** Dado un jugador que pulsa «Jugar», entonces el servidor registra el inicio de la partida (jugador, mazo, dificultad, semilla y fecha) antes de mostrarla. La semilla la elige siempre el servidor.
- **CAP11-F01-AC07:** Dada una partida en curso, entonces el navegador nunca recibe la semilla, el estado del azar, el orden de ningún mazo ni las cartas de la mano de la IA. Solo recibe el estado visible para el jugador.
- **CAP11-F01-AC09:** Dado el turno de la IA, entonces lo juega el servidor y sus eventos llegan en la respuesta a la acción con la que el jugador pasa el turno.

## Contratos de implementación
Según docs/tech/arquitectura.md (sección v0.2) y ADR-0006. `view` y `events` filtrados son un contrato compartido entre el motor, el servidor y el navegador. El tracer mide y anota en el PR el tiempo por acción (OT-008: más de 300 ms es la señal para pasar a un proceso persistente).

## Ajustes y glosario
Partida, Estado visible, Acción, Motor de combate, Semilla.

## Diseño
Igual que v0.1: no hay cambios visibles, salvo que de momento no se pueden jugar cartas.

## Relaciones y prerrequisitos
**ADR-0006 (propuesto)**, **OT-006** y **OT-008:** la unidad no empieza sin aceptarlos. OT-007 (aquí solo el tiempo máximo).

## Primer checkpoint
Falla primero `test_CAP11_F01_AC07_props_sin_semilla_ni_mano_de_la_ia`: hoy las props llevan `seed`.

## Definition of Done
- [ ] test_CAP11_F01_AC01_jugar_crea_partida_started_con_semilla_del_servidor
- [ ] test_CAP11_F01_AC07_props_y_respuestas_sin_semilla_rng_orden_de_mazos_ni_mano_de_la_ia
- [ ] test_CAP11_F01_AC09_pasar_turno_devuelve_eventos_del_turno_de_la_ia (Node real)
- [ ] Vitest: viewFor y filterEvents ocultan la mano de la IA y la carta que roba
- [ ] Tiempo por acción medido y anotado en el PR
- [ ] La CI ejecuta los tests con Node real
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: contrato nuevo entre el servidor y el navegador, proceso externo y persistencia que cambia de forma.

## Fuera de alcance
Jugar cartas y atacar (v0.2/02), retomar y abandonar (v0.2/03) y recompensas (v0.2/04).
