---
{"scheduling": {"version": 1, "id": "v0.2/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["database/migrations/*_add_validation_to_matches_table.php", "app/Models/GameMatch.php", "app/Enums/MatchStatus.php", "app/Http/Controllers/MatchController.php", "app/Services/MatchReplayer.php", "resources/js/Game/replay/cli.js", "resources/js/Game/ui/useMatch.js", "routes/web.php", "tests/Feature/Match/ValidatedMatchTest.php", "tests/fixtures/matches/"], "hotspots": ["database/migrations/", "routes/web.php", "resources/js/Game/"]}}
---
# Unidad v0.2/01: Tracer: el servidor repite la partida en Node y guarda su resultado, no el del cliente

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-01-tracer-partida-validada`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Fontanería de punta a punta de ADR-0005, sin recompensas. «Jugar» crea la partida `started` en el servidor. El navegador juega igual que ahora, pero guarda las acciones del jugador. Al terminar, `POST /partidas/{match}/cerrar` las envía, el servidor ejecuta la repetición en Node y guarda el resultado y los turnos que salen de ella. `POST /partidas` de v0.1 deja de usarse; se elimina en esta unidad junto con sus tests, que se sustituyen por los nuevos.

## Alcance y camino
Base de datos, controlador, servicio, script de Node y el registro de acciones en el cliente. La dificultad se guarda siempre como `normal` hasta v0.2/05. En esta unidad, la pantalla de fin no cambia.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_validation_to_matches_table.php`: status, difficulty, catalog_snapshot, actions, stats, closed_at; result y turns null (planificada)
- `app/Models/GameMatch.php`: estados y casts (existente)
- `app/Enums/MatchStatus.php`: started/valid/invalid/abandoned (planificada)
- `app/Http/Controllers/MatchController.php`: play crea la partida started; close (existente)
- `app/Services/MatchReplayer.php`: ejecuta Node con límite de tiempo (planificada)
- `resources/js/Game/replay/cli.js`: repetición: stdin a stdout (planificada)
- `resources/js/Game/ui/useMatch.js`: registrar acciones del jugador, enviar al cerrar y que «Otra partida» pida una partida nueva (existente)
- `routes/web.php`: POST /partidas/{match}/cerrar (existente)
- `tests/Feature/Match/ValidatedMatchTest.php`: tests con Node real (planificada)
- `tests/fixtures/matches/`: partidas grabadas (planificada)

## Criterios de aceptación
- **CAP11-F01-AC01:** Dado un jugador que pulsa «Jugar», entonces el servidor registra el inicio de la partida (jugador, mazo, dificultad, semilla y fecha) antes de mostrarla. La semilla la elige siempre el servidor.
- **CAP11-F01-AC02:** Dada una partida terminada en el navegador, cuando el cliente envía la lista de acciones del jugador, entonces el servidor repite la partida con la semilla, los mazos y la dificultad del inicio. El resultado y los turnos que se guardan son los de esa repetición, no los que diga el cliente.

## Contratos de implementación
Según docs/tech/arquitectura.md (sección v0.2) y ADR-0005. Formato de acción: el mismo objeto que recibe `applyAction` (`{ type, handIndex, targets }`, `{ type, attacker, target }`, `{ type: "endTurn" }`), con identificadores estables del estado. `catalog_snapshot` es el array `cards` exacto que se entrega como prop. El historial y los totales V/D del menú solo cuentan partidas `valid` (CAP08-F02-AC01 sigue cumpliéndose).

## Ajustes y glosario
Partida, Partida válida, Repetición, Semilla, Motor de combate.

## Diseño
No aplica: no hay cambios visibles.

## Relaciones y prerrequisitos
**ADR-0005 (propuesto)** y **OT-006:** la unidad no empieza sin aceptarlos. OT-007 (límites: en esta unidad solo el tiempo). CAP08-F02 de v0.1.

## Primer checkpoint
Falla primero `test_CAP11_F01_AC02_resultado_del_cliente_se_ignora`: el cliente dice «win» en una partida grabada que en realidad es una derrota.

## Definition of Done
- [ ] test_CAP11_F01_AC01_jugar_registra_partida_started_con_semilla_del_servidor
- [ ] test_CAP11_F01_AC02_resultado_y_turnos_salen_de_la_repeticion (Node real, partida grabada)
- [ ] test_CAP11_F01_AC02_resultado_del_cliente_se_ignora
- [ ] Vitest: CAP11_F01_AC02 la repetición de una partida grabada en el navegador da el mismo estado final
- [ ] test_menu_cuenta_solo_partidas_validas
- [ ] La CI ejecuta el test con Node real
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: contrato nuevo entre el cliente y el servidor, proceso externo y persistencia que cambia de forma.

## Fuera de alcance
Partidas no válidas y límites completos (v0.2/02), instantánea del catálogo frente a ediciones (v0.2/03) y recompensas (v0.2/04).
