---
{"scheduling": {"version": 1, "id": "v0.1/14", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 14, "tier": "M", "dependencies": [{"task": "v0.1/13", "gate": "start"}], "domains": ["MAZ", "IDN"], "paths": ["app/Http/Controllers/DeckController.php", "app/Policies/DeckPolicy.php", "resources/js/Pages/Decks/Index.vue", "resources/js/Pages/Decks/Builder.vue", "tests/Feature/Decks/ManageDecksTest.php"], "hotspots": ["routes/web.php"]}}
---
# Unidad v0.1/14: El jugador lista, edita y borra sus mazos y no puede tocar los de otros

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-14-gestionar-mazos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/13](13-crear-mazo.md) (start).

## Qué construir
La pantalla «Mis mazos», la edición y el borrado con confirmación.

## Alcance y camino
Controlador, política y páginas. El efecto del borrado sobre el mazo seleccionado se resuelve con una FK `nullOnDelete` en v0.1/15. Aquí CAP06-F02-AC03 se cubre hasta donde existe el mazo seleccionado (dependencia `integration`).

## Dominios afectados
MAZ (Mazos), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/DeckController.php`: index/edit/update/destroy (existente)
- `app/Policies/DeckPolicy.php`: dueño (404 si no lo es) (existente)
- `resources/js/Pages/Decks/Index.vue`: Mis mazos (planificada)
- `resources/js/Pages/Decks/Builder.vue`: modo edición (existente)
- `tests/Feature/Decks/ManageDecksTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP06-F02-AC01:** Dado un jugador, cuando abre «Mis mazos» desde el menú principal, entonces ve sus mazos con su nombre y su número de cartas.
- **CAP06-F02-AC02:** Dado un mazo propio, cuando el jugador cambia su nombre o sus cartas, entonces se guarda si cumple las reglas de CAP06-F01-AC01 y CAP06-F01-AC03.
- **CAP06-F02-AC03:** Dado un mazo propio, cuando el jugador lo borra y confirma, entonces desaparece. Si era el mazo seleccionado, el jugador se queda sin mazo seleccionado.
- **CAP06-F02-AC04:** Dado un mazo de otro jugador, cuando alguien intenta verlo, editarlo o borrarlo, entonces recibe un error 404.

## Contratos de implementación
Un mazo ajeno devuelve 404, no 403, para no revelar que existe.

## Ajustes y glosario
Mazo, Mazo seleccionado.

## Diseño
Lista de paneles retro.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP06_F02_AC04_mazo_ajeno_404`.

## Definition of Done
- [ ] test_CAP06_F02_AC01_lista_nombre_y_numero_de_cartas
- [ ] test_CAP06_F02_AC02_editar_con_mismas_reglas
- [ ] test_CAP06_F02_AC03_borrar_con_confirmacion (y sin mazo seleccionado si lo era: pendiente de integración con v0.1/15)
- [ ] test_CAP06_F02_AC04_ver_editar_borrar_ajeno_404
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: autorización por dueño, pero reutiliza la política de v0.1/13.

## Fuera de alcance
Seleccionar el mazo (v0.1/15).
