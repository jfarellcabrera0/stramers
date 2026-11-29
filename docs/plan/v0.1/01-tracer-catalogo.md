---
{"scheduling": {"version": 1, "id": "v0.1/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "M", "dependencies": [{"task": "v0.1/00", "gate": "integration"}, {"task": "v0.1/25", "gate": "start"}], "domains": ["CAT", "PLT"], "paths": ["database/migrations/*_create_cards_table.php", "database/data/cartas.json", "database/seeders/CardSeeder.php", "database/seeders/DatabaseSeeder.php", "app/Models/Card.php", "app/Http/Controllers/CatalogController.php", "routes/web.php", "resources/js/Pages/Catalog/Index.vue", "tests/Feature/Catalog/CardSeederTest.php"], "hotspots": ["database/migrations/", "database/data/cartas.json", "routes/web.php"]}}
---
# Unidad v0.1/01: Tracer: el jugador con sesión ve la lista de las 52 cartas sembradas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-01-tracer-catalogo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/00](00-ci-base.md) (integration) y [v0.1/25](25-migrar-laravel-y-php.md) (start).

## Qué construir
Fontanería real de punta a punta: migración de `cards`, el JSON con las 52 cartas, la siembra idempotente y una ruta `/catalogo` (con sesión iniciada) que muestra la lista de nombres. Sin filtros, sin el aspecto de las cartas y sin acceso desde el menú (eso llega en las unidades 02 y 03).

## Alcance y camino
Base de datos, siembra, controlador y una página Vue mínima. La interfaz se limita a una lista de nombres.

## Dominios afectados
CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_cards_table.php`: tabla cards (planificada)
- `database/data/cartas.json`: fuente de la siembra (52 cartas, equilibrio v0.10) (planificada)
- `database/seeders/CardSeeder.php`: upsert por slug (planificada)
- `database/seeders/DatabaseSeeder.php`: llama a CardSeeder (existente)
- `app/Models/Card.php`: modelo (planificada)
- `app/Http/Controllers/CatalogController.php`: index (planificada)
- `routes/web.php`: GET /catalogo (existente)
- `resources/js/Pages/Catalog/Index.vue`: lista mínima de nombres (planificada)
- `tests/Feature/Catalog/CardSeederTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP02-F01-AC01:** Dada una instalación nueva, cuando se ejecutan las migraciones y la siembra, entonces existen las 52 cartas de la colección original con los valores de coste, daño, vida y texto del prototipo v0.10 (`prototipo/index.html` y `prototipo/README.md`).
- **CAP02-F01-AC02:** Dada cualquier carta, entonces tiene: slug único, nombre único, categoría (streamer, youtuber, meme o construccion), rareza (comun, rara, epica o legendaria), coste en bits, texto, si es obtenible y si es invocación. Daño y vida solo si es creador o construcción. La imagen es opcional.
- **CAP02-F01-AC04:** Dada una base de datos ya sembrada, cuando se repite la siembra, entonces no se duplica ninguna carta y las cartas existentes se identifican por su slug.

## Contratos de implementación
Formato de `cartas.json` y esquema de `cards` según `docs/tech/arquitectura.md`. Los slugs son los ids de `C(id, …)` en `prototipo/index.html`. Los valores salen de las llamadas `C(...)` del prototipo (equilibrio v0.10), traducidos así:
  - rareza: comun→comun, raro→rara, epica→epica, legend→legendaria;
  - categoría: lugar→construccion.

Los campos `token` y `building` del prototipo pasan a `is_token` y a la categoría. Siembra: por defecto solo crea las que faltan (OT-005).

## Ajustes y glosario
Carta, Slug de carta, Catálogo, Categoría, Rareza, Invocación, Obtenible.

## Diseño
No aplica: la lista es provisional y la sustituye la unidad 03.

## Relaciones y prerrequisitos
ADR-0003, OT-005. Origen de los datos: `prototipo/index.html` (los textos y valores que hay en el código del prototipo, no el JSON de V1, porque el prototipo ya aplica el equilibrio).

## Primer checkpoint
Falla primero `test_CAP02_F01_AC01_siembra_crea_52_cartas`, porque no existe la tabla. El camino mínimo es la migración, el JSON y el seeder.

## Definition of Done
- [ ] test_CAP02_F01_AC01_siembra_crea_52_cartas_con_valores_del_prototipo (comprueba al menos 3 cartas concretas, entre ellas Raid coste 4 y TheGrefg coste 6)
- [ ] test_CAP02_F01_AC02_campos_y_restricciones (slug y nombre únicos; atk/hp null en memes)
- [ ] test_CAP02_F01_AC04_resiembra_no_duplica
- [ ] test_catalogo_requiere_sesion_y_lista_nombres
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: persistencia nueva sin concurrencia ni autenticación nueva. Estimación de unas 150 líneas sin contar el JSON.

## Fuera de alcance
Aspecto de las cartas, filtros, sprites, acceso desde el menú y administración.
