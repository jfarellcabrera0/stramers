---
{"scheduling": {"version": 1, "id": "v0.1/15", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 15, "tier": "S", "dependencies": [{"task": "v0.1/14", "gate": "start"}], "domains": ["MAZ", "IDN", "PLT"], "paths": ["database/migrations/*_add_selected_deck_id_to_users_table.php", "app/Http/Controllers/DeckController.php", "resources/js/Pages/Decks/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Decks/SelectDeckTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/15: El jugador elige su mazo seleccionado y el menú lo muestra

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-15-mazo-seleccionado`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/14](14-gestionar-mazos.md) (start).

## Qué construir
Seleccionar un mazo, mostrarlo en el menú y, al borrarlo, quedarse sin mazo seleccionado.

## Alcance y camino
Base de datos, una acción y la interfaz.

## Dominios afectados
MAZ (Mazos), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_selected_deck_id_to_users_table.php`: FK nullOnDelete (planificada)
- `app/Http/Controllers/DeckController.php`: POST /mazos/{deck}/seleccionar (existente)
- `resources/js/Pages/Decks/Index.vue`: botón Seleccionar (existente)
- `resources/js/Pages/Menu.vue`: nombre del mazo seleccionado (existente)
- `tests/Feature/Decks/SelectDeckTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP06-F03-AC01:** Dado un jugador con varios mazos, cuando selecciona uno, entonces ese pasa a ser su único mazo seleccionado.
- **CAP06-F03-AC02:** Dado un jugador con mazo seleccionado, entonces el menú principal muestra su nombre.

## Contratos de implementación
`users.selected_deck_id` con FK a `decks` y `nullOnDelete`, lo que cierra la parte pendiente de CAP06-F02-AC03. La columna `selected` de V2 no se usa.

## Ajustes y glosario
Mazo seleccionado.

## Diseño
Chip con el mazo en el menú.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP06_F03_AC01_solo_uno_seleccionado`.

## Definition of Done
- [ ] test_CAP06_F03_AC01_seleccionar_deja_uno_solo
- [ ] test_CAP06_F03_AC02_menu_muestra_mazo_seleccionado
- [ ] test_borrar_mazo_seleccionado_deja_null (cierra la parte pendiente de CAP06-F02-AC03)
- [ ] test_no_puede_seleccionar_mazo_ajeno_404
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S: una columna y una acción.

## Fuera de alcance
Jugar (v0.1/17).
