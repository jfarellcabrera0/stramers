---
{"scheduling": {"version": 1, "id": "v0.2/13", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 13, "tier": "M", "dependencies": [{"task": "v0.2/11", "gate": "start"}, {"task": "v0.2/02", "gate": "start"}], "domains": ["PRG", "CMB"], "paths": ["resources/js/Game/server/cli.js", "resources/js/Game/engine/", "app/Services/Progression.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Progression/MatchAchievementsTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.2/13: Los logros de partida se desbloquean con los eventos del servidor

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-13-logros-de-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/11](11-logros-catalogo-y-pantalla.md) (start), [v0.2/02](02-acciones-en-el-servidor.md) (start).

## Qué construir
Victorias acumuladas, ganar en Difícil, el récord de TheGrefg, el combo de IlloJuan y la «Vuelta épica» (slug `remontada`) se evalúan sobre los `stats` que acumula el servidor y se muestran al terminar.

## Alcance y camino
Motor en el servidor (solo para exponer eventos), servicio y pantalla de fin.

## Dominios afectados
PRG (Progresión), CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/server/cli.js`: acumular stats: maxDeficitOvercome, grefgRecord, illoCombo… (existente)
- `resources/js/Game/engine/`: eventos necesarios para stats (existente)
- `app/Services/Progression.php`: evaluar los logros de partida con stats (existente)
- `resources/js/Pages/Match/Play.vue`: logros en la pantalla de fin (existente)
- `tests/Feature/Progression/MatchAchievementsTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP14-F01-AC05:** Dado un logro de partida (por ejemplo, ganar en Difícil o ganar con el récord de TheGrefg), entonces su condición se evalúa con los eventos que genera el servidor durante la partida y nunca con datos que envíe el navegador. Al desbloquearse, ocurre lo mismo que en CAP14-F01-AC03, y además aparece en la pantalla de fin.

## Contratos de implementación
Nada de lo que envía el navegador, salvo las acciones, interviene en los logros. Si hace falta un dato, sale del motor como evento.

## Ajustes y glosario
Logro, Partida válida (el logro de remontar se llama «Vuelta épica» para no chocar con la Remontada del glosario, GAP-012).

## Diseño
Lista de logros nuevos en la pantalla de fin.

## Relaciones y prerrequisitos
OQ-015, ADR-0006.

## Primer checkpoint
Falla primero `test_CAP14_F01_AC05_ganar_en_dificil_desbloquea`.

## Definition of Done
- [ ] test_CAP14_F01_AC05_logros_de_partida_desde_stats_del_servidor (Node real, semillas fijas: récord de TheGrefg y vuelta épica)
- [ ] test_CAP14_F01_AC05_partida_abandonada_no_desbloquea
- [ ] Vitest: los stats coinciden con los eventos del motor
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Logros nuevos fuera de OQ-015.
