---
{"scheduling": {"version": 1, "id": "v0.1/08", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 8, "tier": "L", "dependencies": [{"task": "v0.1/03", "gate": "start"}, {"task": "v0.1/04", "gate": "start"}], "domains": ["COL", "IDN", "CAT", "MAZ"], "paths": ["database/migrations/*_create_card_user_table.php", "app/Models/User.php", "app/Services/StarterKit.php", "app/Actions/Fortify/CreateNewUser.php", "config/stramers.php", "app/Http/Controllers/CollectionController.php", "resources/js/Pages/Collection/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Collection/CollectionTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "config/stramers.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/08: El jugador ve su colección y empieza con un kit inicial con el que puede jugar

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-08-coleccion-y-kit-inicial`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/03](03-catalogo-completo.md) (start), [v0.1/04](04-nick-jugador.md) (start).

## Qué construir
Tabla de colección, pantalla «Colección» y entrega del kit inicial al registrarse.

## Alcance y camino
Base de datos, servicio, hook del registro y página. Si OQ-003 se resuelve como C (mazo ya montado), la creación del mazo de inicio se aplaza a v0.1/13 como dependencia `integration`. Esta unidad solo entrega las cartas.

## Dominios afectados
COL (Colección y monedas), IDN (Identidad), CAT (Catálogo), MAZ (Mazos). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_card_user_table.php`: colección (planificada)
- `app/Models/User.php`: relación cards() (existente)
- `app/Services/StarterKit.php`: entrega del kit (planificada)
- `app/Actions/Fortify/CreateNewUser.php`: llamar a StarterKit al registrarse (existente)
- `config/stramers.php`: slugs del kit (planificada)
- `app/Http/Controllers/CollectionController.php`: index (planificada)
- `resources/js/Pages/Collection/Index.vue`: colección (planificada)
- `resources/js/Pages/Menu.vue`: acceso «Colección» (existente)
- `tests/Feature/Collection/CollectionTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP04-F01-AC01:** Dado un jugador, cuando abre «Colección» desde el menú principal, entonces ve las cartas que posee y, atenuadas, las que no posee (sin contar invocaciones), con el contador «X de N».
- **CAP04-F01-AC02:** Dado un jugador, entonces posee como máximo una copia de cada carta.
- **CAP04-F01-AC03:** Dado un jugador recién registrado, entonces recibe un kit inicial de cartas con el que puede construir al menos un mazo válido de 20 cartas. El contenido exacto del kit está en OQ-003.

## Contratos de implementación
Índice único `(user_id, card_id)`. `StarterKit::grant(User)` es idempotente y se ejecuta en la misma transacción que el alta del jugador.

## Ajustes y glosario
Colección, Kit inicial, Carta, Invocación.

## Diseño
Grid con el componente `Card`; las no poseídas, atenuadas como `.unplayable` del prototipo.

## Relaciones y prerrequisitos
**OQ-003 (bloquea el contenido del kit).** Sin resolver, se implementa con el defecto A (16 comunes y 4 raras) y se anota como GAP; el test de AC03 solo comprueba que el kit permite un mazo válido.

## Primer checkpoint
Falla primero `test_CAP04_F01_AC03_registro_entrega_kit_valido`.

## Definition of Done
- [ ] test_CAP04_F01_AC01_coleccion_muestra_poseidas_no_poseidas_y_contador
- [ ] test_CAP04_F01_AC02_una_copia_por_carta (índice único)
- [ ] test_CAP04_F01_AC03_kit_inicial_permite_mazo_de_20_distintas_no_invocacion
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: persistencia nueva enganchada al registro (autenticación).

## Fuera de alcance
Monedas (v0.1/09) y mazos (v0.1/13).
