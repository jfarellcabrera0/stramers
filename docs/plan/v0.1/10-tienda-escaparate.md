---
{"scheduling": {"version": 1, "id": "v0.1/10", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 10, "tier": "S", "dependencies": [{"task": "v0.1/09", "gate": "start"}], "domains": ["TND", "COL", "PLT"], "paths": ["app/Http/Controllers/ShopController.php", "app/Enums/PackType.php", "config/stramers.php", "resources/js/Pages/Shop/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Shop/ShopIndexTest.php"], "hotspots": ["config/stramers.php", "resources/js/Pages/Menu.vue", "routes/web.php"]}}
---
# Unidad v0.1/10: La tienda muestra los tres sobres con su precio y avisa si faltan monedas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-10-tienda-escaparate`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/09](09-monedas.md) (start).

## Qué construir
La pantalla «Tienda», con los sobres Normal, Súper y Mega, su precio, sus rarezas posibles y el saldo, y el botón desactivado si no alcanza.

## Alcance y camino
Lectura de la configuración e interfaz. Comprar llega en v0.1/11; aquí el botón todavía no hace nada.

## Dominios afectados
TND (Tienda), COL (Colección y monedas), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/ShopController.php`: index (planificada)
- `app/Enums/PackType.php`: normal, super, mega con sus rarezas (planificada)
- `config/stramers.php`: precios (existente)
- `resources/js/Pages/Shop/Index.vue`: escaparate (planificada)
- `resources/js/Pages/Menu.vue`: acceso «Tienda» (existente)
- `tests/Feature/Shop/ShopIndexTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP05-F01-AC01:** Dado un jugador, cuando abre «Tienda» desde el menú principal, entonces ve los sobres Normal, Súper y Mega, cada uno con su precio en monedas y las rarezas que puede contener, y su saldo actual.
- **CAP05-F01-AC02:** Dado un saldo menor que el precio de un sobre, entonces su botón de compra está desactivado y muestra «Te faltan X monedas».

## Contratos de implementación
Enum `PackType` con `price()` y `rarities()`. Es el contrato que usa `PackOpener`.

## Ajustes y glosario
Tienda, Sobre, Monedas, Rareza.

## Diseño
Tres paneles de sobre al estilo retro.

## Relaciones y prerrequisitos
**OQ-002 (precios).** Sin resolver, se usa el defecto A desde la configuración y se anota como GAP.

## Primer checkpoint
Falla primero `test_CAP05_F01_AC01_tienda_lista_tres_sobres`.

## Definition of Done
- [ ] test_CAP05_F01_AC01_tienda_lista_sobres_precio_rarezas_y_saldo
- [ ] test_CAP05_F01_AC02_boton_desactivado_y_te_faltan_x_monedas
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S: lectura y una pantalla, sin contrato con varios consumidores.

## Fuera de alcance
Compra y revelado.
