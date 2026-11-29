---
{"scheduling": {"version": 1, "id": "v0.2/05", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 5, "tier": "M", "dependencies": [{"task": "v0.2/01", "gate": "start"}], "domains": ["CMB", "IDN", "PLT"], "paths": ["database/migrations/*_add_last_difficulty_to_users_table.php", "app/Enums/Difficulty.php", "resources/js/Pages/Menu.vue", "app/Http/Controllers/MatchController.php", "resources/js/Game/ai/index.js", "resources/js/Game/replay/cli.js", "tests/Feature/Match/DifficultyTest.php"], "hotspots": ["resources/js/Pages/Menu.vue", "app/Models/User.php", "database/migrations/"]}}
---
# Unidad v0.2/05: El jugador elige Fácil, Normal o Difícil antes de jugar

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-05-elegir-dificultad`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/01](01-tracer-partida-validada.md) (start).

## Qué construir
El selector de dificultad, que se guarda en la partida y en el jugador. La IA recibe el parámetro. En esta unidad, Fácil y Difícil todavía se comportan como Normal; la diferencia llega en v0.2/06. El historial y el menú muestran V/D por dificultad.

## Alcance y camino
Base de datos, menú, controlador y la firma de la IA.

## Dominios afectados
CMB (Combate), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_last_difficulty_to_users_table.php`: última dificultad usada (planificada)
- `app/Enums/Difficulty.php`: easy/normal/hard (planificada)
- `resources/js/Pages/Menu.vue`: selector junto a «Jugar» (existente)
- `app/Http/Controllers/MatchController.php`: dificultad en el inicio (existente)
- `resources/js/Game/ai/index.js`: chooseAction(state, { difficulty }); normal = v0.1 (existente)
- `resources/js/Game/replay/cli.js`: pasar la dificultad (existente)
- `tests/Feature/Match/DifficultyTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP12-F01-AC01:** Dado un jugador en el menú principal, cuando va a jugar, entonces puede elegir entre Fácil, Normal y Difícil. Por defecto se propone la última que usó, o Normal si nunca ha jugado.
- **CAP12-F01-AC02:** Dada una partida en Normal, entonces la IA se comporta exactamente como la IA de v0.1.
- **CAP12-F01-AC04:** Dada una partida registrada, entonces su dificultad se guarda, y el historial y el perfil muestran las victorias y derrotas por dificultad.

## Contratos de implementación
Una dificultad que no sea `easy`, `normal` o `hard` devuelve 422. La firma `chooseAction(state, options)` es un contrato compartido por el navegador, la repetición y la simulación.

## Ajustes y glosario
Dificultad, IA.

## Diseño
Tres botones pixelados seleccionables («Fácil», «Normal», «Difícil») encima de «Jugar»; en el móvil, en una fila.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `CAP12_F01_AC02 normal reproduce partidas grabadas de v0.1` (Vitest).

## Definition of Done
- [ ] test_CAP12_F01_AC01_menu_propone_ultima_dificultad_o_normal
- [ ] CAP12_F01_AC02 normal reproduce exactamente partidas grabadas de v0.1 (Vitest)
- [ ] test_CAP12_F01_AC04_dificultad_guardada_y_vd_por_dificultad
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: cambia la interfaz pública de la IA (3 consumidores), pero sin comportamiento nuevo.

## Fuera de alcance
Comportamiento distinto de Fácil y Difícil.
