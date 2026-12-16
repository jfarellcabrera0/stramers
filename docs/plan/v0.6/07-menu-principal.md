---
{"scheduling": {"version": 1, "id": "v0.6/07", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 7, "tier": "M", "dependencies": [{"task": "v0.6/04", "gate": "start"}, {"task": "v0.6/05", "gate": "start"}, {"task": "v0.6/17", "gate": "start"}], "domains": ["PLT", "TND"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/", "resources/js/Components/Nav/"], "hotspots": []}}
---
# Unidad v0.6/07: Menú principal nuevo: JUGAR grande, sobres sin abrir a la vista y pestañas abajo en el móvil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-07-menu-principal`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/17](17-sobres-regalados.md) (start, el inventario de sobres sin abrir); [v0.6/04](04-sobre-por-datos.md) (start); [v0.6/05](05-apertura-de-sobre.md) (start, ya en `main`).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Menú principal; Menú · móvil (1 · Inicio y 2 · Sobres). Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
1. Marca STRAMERS con su lema, JUGAR («Partida rápida») como acción principal y accesos a SOBRES (con contador de sobres sin abrir), COLECCIÓN, MAZOS y AJUSTES.
2. El sobre sin abrir destacado es un botón: se toca y se abre.
3. En móvil: JUGAR de 358×76 justo sobre la barra inferior. La barra **conserva sus 5 pestañas** (CAP20-F02-AC01); el diseño muestra 4, pero cambiarlo exige decidir cuáles y tocar la spec (GAP-092).
4. Pantalla SOBRES en móvil: carrusel de los sobres sin abrir y ABRIR SOBRE a todo el ancho en el tercio inferior.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
PLT, TND. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Menu.vue`
- `resources/js/Components/Home/`
- `resources/js/Components/Nav/`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Contador:** dado un jugador con N sobres sin abrir, entonces SOBRES muestra N.
- **Sobre destacado:** cuando se toca, entonces empieza la apertura de v0.6/05.
- **Móvil:** a 390 px, JUGAR está en el tercio inferior, sobre la barra de 5 pestañas, y no hay desplazamiento horizontal.
- **Sin regresión:** se mantienen los tests de CAP07-F01 y de v0.4/02.

## Contratos de implementación
El recuento y la lista de sobres sin abrir salen de la prop `unopenedPacks` de v0.6/17; abrir uno usa su ruta y la apertura de v0.6/05. Con 0 sobres no se muestra sobre destacado ni contador.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Contador»
- [ ] Test del criterio «Sobre destacado»
- [ ] Test del criterio «Móvil»
- [ ] Test del criterio «Sin regresión»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.
