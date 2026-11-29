---
{"scheduling": {"version": 1, "id": "v0.1/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [{"task": "v0.1/01", "gate": "start"}, {"task": "v0.1/02", "gate": "start"}], "domains": ["CAT", "PLT"], "paths": ["resources/js/Components/Card/Card.vue", "resources/js/Components/Card/CardSheet.vue", "resources/js/Components/Card/sprite.js", "resources/js/Pages/Catalog/Index.vue", "app/Http/Controllers/CatalogController.php", "resources/js/Pages/Menu.vue", "tests/Feature/Catalog/CatalogTest.php"], "hotspots": ["resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/03: El catálogo muestra las cartas con su aspecto retro, filtros y vista grande en el móvil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-03-catalogo-completo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/01](01-tracer-catalogo.md) (start), [v0.1/02](02-menu-principal.md) (start).

## Qué construir
La pantalla Catálogo definitiva. El componente `Card` y el sprite se usarán en la colección, los mazos, la tienda y la partida.

## Alcance y camino
Controlador e interfaz. Los filtros se aplican en el cliente sobre los datos ya ordenados por el servidor (52 cartas).

## Dominios afectados
CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Card/Card.vue`: carta completa (planificada)
- `resources/js/Components/Card/CardSheet.vue`: carta en grande (móvil) (planificada)
- `resources/js/Components/Card/sprite.js`: sprite pixelado por slug, portado de `sprite()` del prototipo (planificada)
- `resources/js/Pages/Catalog/Index.vue`: grid, filtros y orden (existente)
- `app/Http/Controllers/CatalogController.php`: datos ordenados, sin invocaciones (existente)
- `resources/js/Pages/Menu.vue`: acceso «Catálogo» (existente)
- `tests/Feature/Catalog/CatalogTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP02-F01-AC03:** Dada una invocación, entonces no es obtenible.
- **CAP02-F02-AC01:** Dado un jugador, cuando abre «Catálogo» desde el menú principal, entonces ve todas las cartas que no son invocación, ordenadas por rareza (legendaria primero) y después por coste.
- **CAP02-F02-AC02:** Dada una carta del catálogo, entonces muestra coste, nombre, categoría, rareza y texto. Si es creador o construcción, muestra también daño y vida.
- **CAP02-F02-AC03:** Dado el catálogo, cuando el jugador filtra por categoría, por rareza o por ambas, entonces solo ve las cartas que cumplen todos los filtros elegidos.
- **CAP02-F02-AC04:** Dada una carta sin imagen, entonces se muestra con el sprite pixelado que genera el prototipo para ese slug.
- **CAP02-F02-AC05:** Dada una pantalla de 600 px de ancho o menos, cuando el jugador toca una carta del catálogo, entonces se abre en grande con todo su texto y se cierra con «Cerrar».

## Contratos de implementación
Props de `Catalog/Index`: `cards: Card[]` en el formato de `cartas.json`, con `image_url` null si no hay imagen. `sprite(slug, category)` devuelve un data URL y debe ser determinista (mismo slug, mismo sprite).

## Ajustes y glosario
Catálogo, Carta, Categoría, Rareza, Invocación, Creador, Meme, Construcción.

## Diseño
Igual que el catálogo y la hoja de carta del prototipo v0.10.

## Relaciones y prerrequisitos
ADR-0003.

## Primer checkpoint
Falla primero `test_CAP02_F02_AC01_orden_y_sin_invocaciones`.

## Definition of Done
- [ ] test_CAP02_F01_AC03_invocaciones_no_obtenibles
- [ ] test_CAP02_F02_AC01_orden_por_rareza_y_coste_sin_invocaciones
- [ ] test_CAP02_F02_AC02_props_incluyen_campos_necesarios (atk/hp solo creadores y construcciones)
- [ ] test_CAP02_F02_AC03_filtros_combinables (Vitest si ya existe; si no, una prueba de componente documentada en un GAP hasta v0.1/16)
- [ ] test_CAP02_F02_AC04_sprite_determinista_por_slug
- [ ] test_CAP02_F02_AC05_tocar_carta_abre_hoja (navegador a 390 px)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: solo interfaz y lectura, pero crea componentes compartidos.

## Fuera de alcance
Imágenes subidas (llegan en v0.1/06), posesión de cartas (v0.1/08).
