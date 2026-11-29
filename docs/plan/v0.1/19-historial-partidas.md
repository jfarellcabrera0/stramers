---
{"scheduling": {"version": 1, "id": "v0.1/19", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 19, "tier": "M", "dependencies": [{"task": "v0.1/17", "gate": "start"}], "domains": ["CMB", "IDN", "PLT"], "paths": ["database/migrations/*_create_matches_table.php", "app/Models/GameMatch.php", "app/Http/Controllers/MatchController.php", "app/Http/Requests/StoreMatchRequest.php", "resources/js/Pages/Match/Play.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Match/MatchHistoryTest.php"], "hotspots": ["database/migrations/", "resources/js/Pages/Menu.vue", "routes/web.php"]}}
---
# Unidad v0.1/19: Las partidas terminadas quedan registradas y el menú muestra victorias y derrotas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-19-historial-partidas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/17](17-partida-con-mazo-propio.md) (start).

## Qué construir
Al terminar una partida, el cliente envía el resultado, los turnos, la semilla y el mazo. El menú muestra las victorias y derrotas totales.

## Alcance y camino
Base de datos, endpoint e interfaz.

## Dominios afectados
CMB (Combate), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_matches_table.php`: tabla matches (planificada)
- `app/Models/GameMatch.php`: modelo (planificada)
- `app/Http/Controllers/MatchController.php`: POST /partidas (existente)
- `app/Http/Requests/StoreMatchRequest.php`: validación (planificada)
- `resources/js/Pages/Match/Play.vue`: enviar el resultado al terminar (existente)
- `resources/js/Pages/Menu.vue`: V/D (existente)
- `tests/Feature/Match/MatchHistoryTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP08-F02-AC01:** Dada una partida terminada, entonces se registran la fecha, el mazo usado, el resultado y el número de turnos, y el menú principal muestra las victorias y derrotas totales del jugador.
- **CAP08-F02-AC02:** Dada una partida que el jugador abandona sin terminar, entonces no se registra.

## Contratos de implementación
`POST /partidas { result: win|lose|draw, turns: 1..200, seed: int, deck_id }`. El `deck_id` debe ser del jugador (si no, 404). Sin recompensa (OQ-006). Endpoint con límite de 30 peticiones por minuto.

## Ajustes y glosario
Partida, Semilla, Mazo seleccionado.

## Diseño
Chip «V 3 · D 2» en el menú.

## Relaciones y prerrequisitos
ADR-0002 (el resultado no se valida en v0.1), OQ-006.

## Primer checkpoint
Falla primero `test_CAP08_F02_AC01_registra_partida`.

## Definition of Done
- [ ] test_CAP08_F02_AC01_registra_partida_y_menu_muestra_totales
- [ ] test_CAP08_F02_AC02_partida_abandonada_no_se_registra (salir sin terminar no envía nada; prueba de componente)
- [ ] test_deck_ajeno_404_y_validacion
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: persistencia nueva sencilla.

## Fuera de alcance
Recompensas, ranking y repetir partidas.
