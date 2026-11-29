---
{"scheduling": {"version": 1, "id": "v0.2/09", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 9, "tier": "M", "dependencies": [{"task": "v0.2/04", "gate": "start"}], "domains": ["PRG", "IDN", "PLT"], "paths": ["database/migrations/*_add_xp_and_level_to_users_table.php", "app/Services/Progression.php", "config/stramers.php", "resources/js/Pages/Menu.vue", "resources/js/Pages/Match/Play.vue", "tests/Feature/Progression/XpTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "config/stramers.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.2/09: Las partidas válidas dan experiencia y el menú muestra el nivel

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-09-experiencia-y-nivel`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/04](04-recompensa-por-victoria.md) (start).

## Qué construir
Experiencia por cada partida válida, el nivel calculado y su visualización en el menú y en la pantalla de fin.

## Alcance y camino
Base de datos, servicio e interfaz.

## Dominios afectados
PRG (Progresión), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_xp_and_level_to_users_table.php`: xp y level (planificada)
- `app/Services/Progression.php`: experiencia y cálculo del nivel (existente)
- `config/stramers.php`: XP por resultado y dificultad, tabla de niveles (existente)
- `resources/js/Pages/Menu.vue`: nivel y barra (existente)
- `resources/js/Pages/Match/Play.vue`: «+N XP» (existente)
- `tests/Feature/Progression/XpTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP13-F01-AC01:** Dada una partida válida terminada, entonces el jugador gana la experiencia configurada para su resultado y su dificultad, y la pantalla de fin muestra «+N XP».
- **CAP13-F01-AC02:** Dado un jugador, entonces su nivel se calcula a partir de su experiencia con la tabla de la configuración, y el menú principal muestra su nivel y una barra con lo que le falta para el siguiente.
- **CAP13-F01-AC04:** Dada una partida no válida o abandonada, entonces no da experiencia.

## Contratos de implementación
`level` se guarda (para consultas y para el perfil), pero siempre es una función pura de `xp`: `Progression::levelFor(int $xp)`. La experiencia se guarda en la partida (`matches.xp`), así que no se suma dos veces.

## Ajustes y glosario
Experiencia, Nivel, Partida válida.

## Diseño
Chip «Nv. N» y una barra pixelada de 10 segmentos.

## Relaciones y prerrequisitos
**OQ-014 (valores).** Sin resolver, se usa el defecto A y se anota como GAP.

## Primer checkpoint
Falla primero `test_CAP13_F01_AC01_victoria_valida_da_xp`.

## Definition of Done
- [ ] test_CAP13_F01_AC01_xp_por_resultado_y_dificultad
- [ ] test_CAP13_F01_AC02_nivel_desde_tabla_y_menu_muestra_barra
- [ ] test_CAP13_F01_AC04_invalida_y_abandonada_no_dan_xp
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Recompensa por nivel (v0.2/10).
