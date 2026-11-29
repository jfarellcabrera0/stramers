---
{"scheduling": {"version": 1, "id": "v0.2/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "L", "dependencies": [{"task": "v0.2/01", "gate": "start"}], "domains": ["CMB"], "paths": ["app/Services/MatchCloser.php", "app/Services/MatchReplayer.php", "app/Console/Commands/AbandonStaleMatches.php", "routes/console.php", "app/Http/Requests/CloseMatchRequest.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Match/InvalidMatchTest.php"], "hotspots": ["routes/console.php"]}}
---
# Unidad v0.2/02: Las partidas tramposas, repetidas o abandonadas no cuentan

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-02-partidas-no-validas-y-abandonadas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/01](01-tracer-partida-validada.md) (start).

## Qué construir
Cerrar una partida es seguro: las acciones ilegales o fuera de límites dejan la partida `invalid`, un segundo cierre devuelve la misma respuesta sin hacer nada más, y las partidas sin cerrar caducan a las 24 horas.

## Alcance y camino
Servidor y un mensaje en la pantalla de fin.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/MatchCloser.php`: cierre idempotente en transacción (planificada)
- `app/Services/MatchReplayer.php`: límites de OT-007 (existente)
- `app/Console/Commands/AbandonStaleMatches.php`: started de más de 24 h pasa a abandoned (planificada)
- `routes/console.php`: programación diaria u horaria (existente)
- `app/Http/Requests/CloseMatchRequest.php`: tamaño y forma de actions (planificada)
- `resources/js/Pages/Match/Play.vue`: aviso de partida no válida en el fin (existente)
- `tests/Feature/Match/InvalidMatchTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP11-F01-AC03:** Dada una repetición en la que una acción no es legal, que no termina o que supera los límites de tiempo o de número de acciones, entonces la partida queda como no válida. No cuenta en las victorias ni en las derrotas, y no da monedas, experiencia ni logros. La pantalla de fin lo indica.
- **CAP11-F01-AC04:** Dada una partida ya cerrada, cuando el cliente vuelve a enviarla, entonces no se duplica ni da recompensas dos veces, y la respuesta es la misma que la primera vez.
- **CAP11-F01-AC05:** Dada una partida iniciada que no se cierra en 24 horas, entonces queda como abandonada y no aparece en el historial ni cuenta en las victorias y derrotas.

## Contratos de implementación
Motivos de `invalid_reason`: `illegal_action`, `not_finished`, `too_many_actions`, `replay_timeout`, `replay_error`, `replay_unavailable`. El cierre bloquea la fila de la partida (`lockForUpdate`) para que dos cierres simultáneos no se procesen a la vez. Solo el dueño puede cerrar (404 si no lo es).

## Ajustes y glosario
Partida válida, Repetición.

## Diseño
En la pantalla de fin: «Esta partida no se ha podido validar y no cuenta».

## Relaciones y prerrequisitos
OT-007.

## Primer checkpoint
Falla primero `test_CAP11_F01_AC03_accion_ilegal_invalida`.

## Definition of Done
- [ ] test_CAP11_F01_AC03_accion_ilegal_invalida_y_no_cuenta
- [ ] test_CAP11_F01_AC03_limites_de_acciones_tamano_y_tiempo
- [ ] test_CAP11_F01_AC04_segundo_cierre_misma_respuesta_sin_efectos
- [ ] test_CAP11_F01_AC05_started_de_mas_de_24h_pasa_a_abandoned_y_no_aparece
- [ ] test_cerrar_partida_ajena_404
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: concurrencia (cierres simultáneos) y entrada no confiable del cliente.

## Fuera de alcance
Recompensas.
