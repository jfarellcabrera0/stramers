---
{"scheduling": {"version": 1, "id": "v0.2/13", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 13, "tier": "M", "dependencies": [{"task": "v0.2/11", "gate": "start"}, {"task": "v0.2/02", "gate": "start"}], "domains": ["PRG", "CMB"], "paths": ["resources/js/Game/replay/cli.js", "resources/js/Game/engine/", "app/Services/Progression.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Progression/MatchAchievementsTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.2/13: Los logros de partida se desbloquean con lo que dice la repetición del servidor

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-13-logros-de-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/11](11-logros-catalogo-y-pantalla.md) (start), [v0.2/02](02-partidas-no-validas-y-abandonadas.md) (start).

## Qué construir
Victorias acumuladas, ganar en Difícil, el récord de TheGrefg, el combo de IlloJuan y la remontada se evalúan sobre `stats` de la repetición y se muestran al terminar.

## Alcance y camino
Repetición, motor (solo para exponer eventos), servicio y pantalla de fin.

## Dominios afectados
PRG (Progresión), CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/replay/cli.js`: stats: maxDeficitOvercome, grefgRecord, illoCombo… (existente)
- `resources/js/Game/engine/`: eventos necesarios para stats (existente)
- `app/Services/Progression.php`: evaluar los logros de partida con stats (existente)
- `resources/js/Pages/Match/Play.vue`: logros en la pantalla de fin (existente)
- `tests/Feature/Progression/MatchAchievementsTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP14-F01-AC04:** Dado un logro de partida (por ejemplo, ganar en Difícil o ganar con el récord de TheGrefg), entonces su condición se evalúa sobre la repetición del servidor (CAP11-F01-AC02) y nunca sobre datos que envíe el cliente. Al desbloquearse, ocurre lo mismo que en CAP14-F01-AC03, y además aparece en la pantalla de fin.

## Contratos de implementación
Nada de lo que envía el cliente, salvo las acciones, interviene en los logros. Si hace falta un dato, sale del motor como evento.

## Ajustes y glosario
Logro, Repetición, Partida válida, Remontada.

## Diseño
Lista de logros nuevos en la pantalla de fin.

## Relaciones y prerrequisitos
OQ-015, ADR-0005.

## Primer checkpoint
Falla primero `test_CAP14_F01_AC04_ganar_en_dificil_desbloquea`.

## Definition of Done
- [ ] test_CAP14_F01_AC04_logros_de_partida_desde_stats_de_la_repeticion (Node real, partidas grabadas: récord de TheGrefg y remontada)
- [ ] test_CAP14_F01_AC04_partida_invalida_no_desbloquea
- [ ] Vitest: los stats de la repetición coinciden con los eventos del motor
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Logros nuevos fuera de OQ-015.
