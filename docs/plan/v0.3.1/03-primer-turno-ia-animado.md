---
{"scheduling": {"version": 1, "id": "v0.3.1/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [], "domains": ["CMB"], "paths": ["resources/js/Game/server/cli.js", "app/Services/MatchService.php", "resources/js/Game/ui/aiSteps.js", "tests/Feature/Match/FirstAiTurnTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.3.1/03: Si empieza la IA, su primer turno también se ve paso a paso

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3.1-03-primer-turno-ia-animado`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Cuando la IA empieza la partida, la pantalla se abre con lo que el jugador veía antes de ese turno y reproduce el turno de la IA paso a paso (GAP-034).

## Alcance y camino
Motor en el servidor, servicio y navegador.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/server/cli.js`: create devuelve steps del primer turno y el view previo (existente)
- `app/Services/MatchService.php`: guardar y entregar esos steps al abrir (existente)
- `resources/js/Game/ui/aiSteps.js`: reproducir al abrir la pantalla (existente)
- `tests/Feature/Match/FirstAiTurnTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP11-F01-AC16:** Dada una partida nueva en la que empieza la IA, cuando se abre la pantalla, entonces el primer turno de la IA también se reproduce acción a acción, partiendo de lo que el jugador veía antes de ese turno.

## Contratos de implementación
`create` devuelve `initialView` (antes del turno de la IA) y `steps`, con el mismo formato que una acción. Si la pantalla se recarga después, se abre en el estado final sin repetir (GAP-035).

## Ajustes y glosario
Estado visible, IA.

## Diseño
Igual que el turno de la IA de v0.2.1/02.

## Relaciones y prerrequisitos
GAP-034 (resuelto).

## Primer checkpoint
Falla primero `test_CAP11_F01_AC16_partida_que_empieza_la_ia_trae_steps_del_primer_turno`.

## Definition of Done
- [ ] test_CAP11_F01_AC16_partida_que_empieza_la_ia_trae_steps_y_view_inicial_sin_informacion_oculta (Node real, semilla en la que empieza la IA)
- [ ] Vitest: al abrir con steps se reproducen y al recargar no
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Partidas entre amigos (no hay IA).
