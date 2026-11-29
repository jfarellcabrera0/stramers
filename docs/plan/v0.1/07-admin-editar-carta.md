---
{"scheduling": {"version": 1, "id": "v0.1/07", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 7, "tier": "M", "dependencies": [{"task": "v0.1/06", "gate": "start"}, {"task": "v0.1/13", "gate": "integration"}], "domains": ["ADM", "CAT", "COL", "MAZ"], "paths": ["app/Http/Controllers/Admin/CardController.php", "app/Http/Requests/Admin/CardRequest.php", "app/Services/CardImageStore.php", "resources/js/Pages/Admin/Cards/Form.vue", "tests/Feature/Admin/UpdateCardTest.php"], "hotspots": []}}
---
# Unidad v0.1/07: Un administrador edita una carta sin romper colecciones ni mazos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-07-admin-editar-carta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/06](06-admin-crear-carta.md) (start), [v0.1/13](13-crear-mazo.md) (integration).

## Qué construir
Edición de cartas desde `/admin/cartas/{card}/editar`.

## Alcance y camino
Controlador, Request, servicio de imagen y página. El slug no se puede editar (ver la nota de contratos).

## Dominios afectados
ADM (Administración), CAT (Catálogo), COL (Colección y monedas), MAZ (Mazos). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/Admin/CardController.php`: edit/update (existente)
- `app/Http/Requests/Admin/CardRequest.php`: unicidad que ignora la propia carta (existente)
- `app/Services/CardImageStore.php`: borrar la imagen anterior (existente)
- `resources/js/Pages/Admin/Cards/Form.vue`: modo edición (existente)
- `tests/Feature/Admin/UpdateCardTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP03-F02-AC01:** Dado un administrador, cuando edita una carta con valores válidos, entonces se guarda y el catálogo muestra los valores nuevos.
- **CAP03-F02-AC02:** Dada una edición, entonces se aplican las mismas validaciones de CAP03-F01-AC02. El nombre y el slug deben ser únicos sin contar la propia carta.
- **CAP03-F02-AC03:** Dada una carta con imagen, cuando se sustituye la imagen, entonces la imagen anterior se borra del almacenamiento.
- **CAP03-F02-AC04:** Dada una carta que está en colecciones y mazos, cuando se edita, entonces esas colecciones y mazos siguen conteniendo la carta.

## Contratos de implementación
El slug es inmutable (ADR-0003): el formulario lo muestra pero no lo envía. Si se envía, se ignora. CAP03-F02-AC02 habla de la unicidad del slug; al ser inmutable, se cumple siempre.

## Ajustes y glosario
Carta, Slug de carta, Colección, Mazo.

## Diseño
Igual que v0.1/06.

## Relaciones y prerrequisitos
ADR-0003. Dependencia `integration` con v0.1/13: el test de AC04 sobre mazos necesita la tabla `card_deck`. Si no existe aún, el test solo cubre la colección y queda pendiente de integración.

## Primer checkpoint
Falla primero `test_CAP03_F02_AC02_nombre_unico_salvo_ella_misma`.

## Definition of Done
- [ ] test_CAP03_F02_AC01_editar_actualiza_catalogo
- [ ] test_CAP03_F02_AC02_mismas_validaciones_y_unicidad_excepto_propia
- [ ] test_CAP03_F02_AC03_reemplazar_imagen_borra_anterior
- [ ] test_CAP03_F02_AC04_colecciones_y_mazos_conservan_carta
- [ ] test_slug_no_editable
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Cambiar efectos y retirar cartas.
