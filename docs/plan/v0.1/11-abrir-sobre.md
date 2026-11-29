---
{"scheduling": {"version": 1, "id": "v0.1/11", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 11, "tier": "L", "dependencies": [{"task": "v0.1/10", "gate": "start"}, {"task": "v0.1/08", "gate": "start"}], "domains": ["TND", "COL", "CAT"], "paths": ["app/Services/PackOpener.php", "app/Http/Controllers/ShopController.php", "config/stramers.php", "resources/js/Pages/Shop/Index.vue", "tests/Feature/Shop/OpenPackTest.php"], "hotspots": ["config/stramers.php", "routes/web.php"]}}
---
# Unidad v0.1/11: Comprar un sobre cobra, entrega 5 cartas y convierte las repetidas en monedas de forma atómica

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-11-abrir-sobre`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/10](10-tienda-escaparate.md) (start), [v0.1/08](08-coleccion-y-kit-inicial.md) (start).

## Qué construir
La compra completa en el servidor. Devuelve las 5 cartas con `isNew` y `coins`. La interfaz de esta unidad muestra el resultado como una lista simple; el revelado animado es v0.1/12.

## Alcance y camino
Servicio, controlador y una interfaz mínima. El azar se inyecta (`Random\Randomizer`) para poder probarlo.

## Dominios afectados
TND (Tienda), COL (Colección y monedas), CAT (Catálogo). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/PackOpener.php`: sorteo y transacción (planificada)
- `app/Http/Controllers/ShopController.php`: POST /tienda/sobres/{type} (existente)
- `config/stramers.php`: monedas por repetida (existente)
- `resources/js/Pages/Shop/Index.vue`: botón comprar (existente)
- `tests/Feature/Shop/OpenPackTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP05-F02-AC01:** Dado un saldo suficiente, cuando el jugador compra un sobre, entonces se descuenta su precio y el jugador recibe 5 cartas.
- **CAP05-F02-AC02:** Dado cada tipo de sobre, entonces sus cartas salen solo de cartas obtenibles que no son invocación, de estas rarezas:
  - Normal: comun y rara;
  - Súper: comun, rara y epica;
  - Mega: rara, epica y legendaria.
- **CAP05-F02-AC03:** Dada una carta repetida, entonces no se añade a la colección y se convierte en monedas: comun 300, rara 400, epica 1000 y legendaria 2000.
- **CAP05-F02-AC04:** Dado un fallo en cualquier punto de la compra, entonces no se cobra nada y no se entrega ninguna carta.
- **CAP05-F02-AC05:** Dadas dos compras simultáneas del mismo jugador con saldo para una sola, entonces solo una se completa y la otra se rechaza por saldo insuficiente.
- **CAP05-F02-AC06:** Dada una compra, entonces el contenido del sobre lo decide el servidor y las cartas siempre van al jugador con la sesión iniciada. La petición no acepta ni la lista de cartas ni el destinatario.

## Contratos de implementación
`POST /tienda/sobres/{type}` sin cuerpo. Respuesta (props de Inertia o JSON): `{ cards: [{ slug, name, rarity, isNew, coins }], balance }`.

Errores:
- 422 `insufficient_coins`;
- 404 si el tipo no existe;
- 503 `empty_pool` si no hay cartas obtenibles de esas rarezas.

Se ignora cualquier `user`, `cards` o `data` que llegue en la petición.

## Ajustes y glosario
Sobre, Repetida, Monedas, Colección, Obtenible, Invocación.

## Diseño
Mínimo, provisional.

## Relaciones y prerrequisitos
ADR-0004, **OQ-002 (precio)** y **OQ-004 (probabilidades).** Sin resolver, se usa sorteo uniforme y precios de configuración, anotados como GAP. Los errores 1 a 4 de V2 están en `docs/tech/legado.md`.

## Primer checkpoint
Falla primero `test_CAP05_F02_AC06_ignora_destinatario_y_cartas_del_cliente`, el error más grave de V2.

## Definition of Done
- [ ] test_CAP05_F02_AC01_cobra_precio_y_entrega_5
- [ ] test_CAP05_F02_AC02_rarezas_por_tipo_solo_obtenibles_sin_invocaciones (con un randomizer con semilla y muchos sorteos)
- [ ] test_CAP05_F02_AC03_repetidas_se_convierten_en_monedas (poseída y repetida en el mismo sobre; los 4 valores)
- [ ] test_CAP05_F02_AC04_fallo_a_mitad_no_cobra_ni_entrega (fallo forzado tras el cobro)
- [ ] test_CAP05_F02_AC05_compras_simultaneas_solo_una_con_saldo_justo
- [ ] test_CAP05_F02_AC06_ignora_destinatario_y_cartas_del_cliente
- [ ] test_saldo_insuficiente_422
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: transacción con varios participantes (saldo, colección y movimientos) y concurrencia.

## Fuera de alcance
Animación del revelado (v0.1/12).
