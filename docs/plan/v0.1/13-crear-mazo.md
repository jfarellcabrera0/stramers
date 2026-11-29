---
{"scheduling": {"version": 1, "id": "v0.1/13", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 13, "tier": "M", "dependencies": [{"task": "v0.1/08", "gate": "start"}], "domains": ["MAZ", "COL", "CAT", "PLT"], "paths": ["database/migrations/*_create_decks_tables.php", "app/Models/Deck.php", "app/Http/Requests/DeckRequest.php", "app/Http/Controllers/DeckController.php", "app/Policies/DeckPolicy.php", "resources/js/Pages/Decks/Builder.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Decks/CreateDeckTest.php"], "hotspots": ["database/migrations/", "routes/web.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/13: El jugador crea un mazo de 20 cartas distintas de su colección

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-13-crear-mazo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/08](08-coleccion-y-kit-inicial.md) (start).

## Qué construir
Constructor de mazos: tu colección a un lado, el mazo en construcción al otro, el contador X/20 y Guardar. En el móvil, una sola columna con el mazo plegable.

## Alcance y camino
Base de datos, Request, controlador, política y página. Por ahora la lista «Mis mazos» solo existe como destino tras guardar (la completa v0.1/14).

## Dominios afectados
MAZ (Mazos), COL (Colección y monedas), CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_decks_tables.php`: decks y card_deck (planificada)
- `app/Models/Deck.php`: modelo (planificada)
- `app/Http/Requests/DeckRequest.php`: reglas de construcción (planificada)
- `app/Http/Controllers/DeckController.php`: create/store (planificada)
- `app/Policies/DeckPolicy.php`: dueño (planificada)
- `resources/js/Pages/Decks/Builder.vue`: constructor (planificada)
- `resources/js/Pages/Menu.vue`: acceso «Mis mazos» (existente)
- `tests/Feature/Decks/CreateDeckTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP06-F01-AC01:** Dado un jugador, cuando crea un mazo con un nombre de 1 a 30 caracteres y exactamente 20 cartas distintas de su colección, entonces se guarda y aparece en «Mis mazos».
- **CAP06-F01-AC02:** Dado un mazo en construcción con un número de cartas distinto de 20, entonces el botón «Guardar» está desactivado y muestra «X/20».
- **CAP06-F01-AC03:** Dada una petición con cartas que el jugador no posee, invocaciones, cartas repetidas o un número de cartas distinto de 20, entonces el servidor la rechaza con un error de validación y no guarda nada.

## Contratos de implementación
`DeckRequest`: `name` 1–30; `cards` es un array de exactamente 20 ids distintos que existen en `card_user` del jugador y con `is_token=false`. El `user_id` sale siempre de la sesión.

## Ajustes y glosario
Mazo, Colección, Invocación.

## Diseño
Como el `crear-mazo` de V2, pero con el componente `Card` y en estilo retro.

## Relaciones y prerrequisitos
OQ-005 (reglas confirmadas por defecto). Si OQ-003=C, aquí se añade la creación del mazo de inicio (dependencia `integration` con v0.1/08).

## Primer checkpoint
Falla primero `test_CAP06_F01_AC03_rechaza_carta_no_poseida`.

## Definition of Done
- [ ] test_CAP06_F01_AC01_crea_mazo_valido_de_20_distintas
- [ ] test_CAP06_F01_AC02_guardar_desactivado_muestra_x_de_20 (componente)
- [ ] test_CAP06_F01_AC03_rechaza_no_poseidas_invocaciones_repetidas_y_cantidad_distinta (4 casos, sin guardar nada)
- [ ] test_user_id_del_cliente_se_ignora
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: persistencia nueva sin concurrencia.

## Fuera de alcance
Editar, borrar y seleccionar.
