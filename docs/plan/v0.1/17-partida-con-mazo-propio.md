---
{"scheduling": {"version": 1, "id": "v0.1/17", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 17, "tier": "M", "dependencies": [{"task": "v0.1/15", "gate": "start"}, {"task": "v0.1/16", "gate": "start"}], "domains": ["CMB", "MAZ", "PLT"], "paths": ["app/Http/Controllers/MatchController.php", "resources/js/Pages/Menu.vue", "resources/js/Game/engine/", "tests/Feature/Match/PlayWithDeckTest.php"], "hotspots": ["resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/17: «Jugar» arranca la partida con el mazo seleccionado del jugador

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-17-partida-con-mazo-propio`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/15](15-mazo-seleccionado.md) (start), [v0.1/16](16-partida-ia-en-app.md) (start).

## Qué construir
El botón «Jugar» del menú abre la partida con el mazo seleccionado (barajado con la semilla) contra un mazo aleatorio de la IA.

## Alcance y camino
Controlador, menú y el parámetro `playerDeck` del motor.

## Dominios afectados
CMB (Combate), MAZ (Mazos), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/MatchController.php`: prop deck = slugs del mazo seleccionado (existente)
- `resources/js/Pages/Menu.vue`: botón Jugar y «Elige un mazo» (existente)
- `resources/js/Game/engine/`: playerDeck en createMatch (existente)
- `tests/Feature/Match/PlayWithDeckTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP08-F01-AC01:** Dado un jugador con mazo seleccionado, cuando pulsa «Jugar» en el menú principal, entonces empieza una partida contra la IA con las reglas del prototipo v0.10.
- **CAP08-F01-AC02:** Dado un jugador sin mazo seleccionado, entonces «Jugar» está desactivado y muestra «Elige un mazo».
- **CAP08-F01-AC03:** Dada una partida, entonces el mazo del jugador son las 20 cartas de su mazo seleccionado, barajadas. El de la IA es un mazo aleatorio con la composición del prototipo.

## Contratos de implementación
Sin mazo seleccionado, `GET /partida` redirige al menú con el aviso «Elige un mazo». En el mazo de la IA, la composición y el emparejamiento LMDShow/CameraCafé son los de `buildDeck()` del prototipo.

## Ajustes y glosario
Mazo seleccionado, Partida, IA.

## Diseño
Botón «Jugar» destacado (`.btn.primary`).

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP08_F01_AC02_sin_mazo_seleccionado_jugar_desactivado`.

## Definition of Done
- [ ] test_CAP08_F01_AC01_jugar_con_mazo_seleccionado_abre_partida
- [ ] test_CAP08_F01_AC02_sin_mazo_seleccionado_desactivado_y_elige_un_mazo
- [ ] CAP08_F01_AC03 el mazo del jugador son sus 20 cartas barajadas y el de la IA respeta la composición (Vitest)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Historial.
