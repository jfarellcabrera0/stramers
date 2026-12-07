---
{"scheduling": {"version": 1, "id": "v0.4/07", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 7, "tier": "L", "dependencies": [{"task": "v0.4/05", "gate": "integration"}], "domains": ["CMB", "PLT"], "paths": ["database/migrations/*_add_tutorial_to_users_and_matches.php", "config/stramers.php", "resources/js/Game/tutorial/steps.js", "app/Services/MatchService.php", "resources/js/Components/Tutorial/Coachmark.vue", "routes/web.php", "tests/Feature/Match/TutorialTest.php"], "hotspots": ["database/migrations/", "resources/js/Game/", "routes/web.php"]}}
---
# Unidad v0.4/07: Tracer del tutorial: una partida guiada con mazos y azar fijos, sin recompensas ni historial

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-07-tracer-tutorial`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/05](05-partida-mas-clara.md) (integration).

## Qué construir
La partida guiada de punta a punta: el servidor crea una partida `mode=tutorial` con semilla y mazos fijos, los avisos señalan cada concepto y solo se acepta la acción del paso actual. Al terminar no cuenta en el historial ni da nada.

## Alcance y camino
Base de datos, servidor, motor (solo leer el paso), interfaz y datos de los pasos. El ofrecimiento, saltar y repetir llegan en v0.4/08; la recompensa, en v0.4/09.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_tutorial_to_users_and_matches.php`: users.tutorial_status, tutorial_rewarded_at; matches.mode=tutorial (planificada)
- `config/stramers.php`: semilla y mazos del tutorial (existente)
- `resources/js/Game/tutorial/steps.js`: pasos guiados como datos (planificada)
- `app/Services/MatchService.php`: solo la acción del paso actual en mode=tutorial (existente)
- `resources/js/Components/Tutorial/Coachmark.vue`: aviso tipo foco (planificada)
- `routes/web.php`: POST /tutorial (existente)
- `tests/Feature/Match/TutorialTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP22-F01-AC02:** Dado el tutorial, entonces es una partida corta contra la IA con mazos y azar fijos. Unos avisos señalan cada concepto en su momento: bits, jugar una carta, elegir objetivo, atacar con un creador, viewers y pasar turno. En cada paso solo se permite la acción indicada.
- **CAP22-F01-AC06:** Dada una pantalla de 390 px, entonces los avisos del tutorial no tapan lo que señalan y se pueden leer sin desplazarse.
- **CAP22-F01-AC07:** Dada una partida de tutorial, entonces no cuenta en las victorias y derrotas, ni da experiencia, monedas ni logros de partida. El sobre gratis de CAP22-F01-AC04 sí cuenta como un sobre abierto para los logros de sobres y de colección (CAP14-F01-AC03).

## Contratos de implementación
Según docs/tech/arquitectura.md (sección v0.4). El servidor es quien impone el paso (no solo el navegador). Los pasos cubren, en este orden: bits, jugar una carta, elegir objetivo, atacar con un creador, viewers y pasar turno. La semilla fija debe ser una en la que **empiece el jugador**, para no depender del primer turno animado de la IA (GAP-066). Al terminar no se llama a `Progression` ni a los logros de partida.

## Ajustes y glosario
Tutorial, Bits, Viewers.

## Diseño
docs/design/estilo.md, «Tutorial».

## Relaciones y prerrequisitos
OQ-028 y OQ-030 (resueltas), GAP-066.

## Primer checkpoint
Falla primero `test_CAP22_F01_AC02_en_el_tutorial_solo_se_acepta_la_accion_del_paso` (Node real).

## Definition of Done
- [ ] test_CAP22_F01_AC02_partida_con_semilla_y_mazos_fijos_y_solo_la_accion_del_paso
- [ ] test_CAP22_F01_AC07_el_tutorial_no_cuenta_ni_da_xp_monedas_ni_logros_de_partida
- [ ] test_semilla_del_tutorial_empieza_el_jugador
- [ ] Vitest: los pasos guiados llegan al final con una partida de la semilla fija
- [ ] Prueba manual de CAP22_F01_AC06 a 390 px, con capturas de cada paso en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: modo de partida nuevo que el servidor impone, con estado guardado.

## Fuera de alcance
Ofrecer, saltar y recompensa.
