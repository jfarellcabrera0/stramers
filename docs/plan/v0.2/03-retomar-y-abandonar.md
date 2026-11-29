---
{"scheduling": {"version": 1, "id": "v0.2/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [{"task": "v0.2/02", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["app/Http/Controllers/MatchController.php", "app/Console/Commands/AbandonStaleMatches.php", "routes/console.php", "resources/js/Pages/Menu.vue", "tests/Feature/Match/ResumeMatchTest.php"], "hotspots": ["routes/console.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.2/03: Recargar la página retoma la partida y las que no terminan caducan

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-03-retomar-y-abandonar`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/02](02-acciones-en-el-servidor.md) (start).

## Qué construir
Una sola partida en curso por jugador, que se retoma desde el menú o recargando, y caducidad a las 24 horas.

## Alcance y camino
Controlador, tarea programada y menú.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/MatchController.php`: «Jugar» retoma la partida started (existente)
- `app/Console/Commands/AbandonStaleMatches.php`: started de más de 24 h pasa a abandoned (planificada)
- `routes/console.php`: programación (existente)
- `resources/js/Pages/Menu.vue`: «Continuar partida» si hay una en curso (existente)
- `tests/Feature/Match/ResumeMatchTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP11-F01-AC10:** Dada una partida en curso, cuando el jugador recarga la página o vuelve a «Jugar» antes de 24 horas, entonces retoma la misma partida en el mismo punto.
- **CAP11-F01-AC05:** Dada una partida iniciada que no se cierra en 24 horas, entonces queda como abandonada y no aparece en el historial ni cuenta en las victorias y derrotas.

## Contratos de implementación
Al retomar, el navegador recibe `view`, `legalActions` y `seq` actuales, sin repetir eventos ya animados.

## Ajustes y glosario
Partida, Estado visible.

## Diseño
En el menú, el botón «Jugar» pasa a ser «Continuar partida» si hay una en curso.

## Relaciones y prerrequisitos
OT-007 (una partida en curso por jugador).

## Primer checkpoint
Falla primero `test_CAP11_F01_AC10_recargar_retoma_mismo_punto`.

## Definition of Done
- [ ] test_CAP11_F01_AC10_recargar_o_jugar_retoma_misma_partida_y_punto
- [ ] test_CAP11_F01_AC05_started_de_mas_de_24h_pasa_a_abandoned_y_no_cuenta
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Rendirse (no está en la spec).
