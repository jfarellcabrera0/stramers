---
{"scheduling": {"version": 1, "id": "v0.6/73", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 73, "tier": "M", "dependencies": [], "domains": ["TND", "PLT"], "paths": ["resources/js/Pages/Shop/", "resources/js/Components/Shop/"], "hotspots": []}}
---
# Unidad v0.6/73: La tienda muestra el destacado con su precio, la rejilla de artículos con sus cuatro estados y «Tu equipo»

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-73-tienda-destacado-y-articulos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- En Destacado solo sale el reverso destacado; el diseño muestra debajo una rejilla de artículos.
- El precio es un botón lima «COMPRAR»; el diseño usa un chip de precio con la moneda.
- No hay panel «Tu equipo» en escritorio.
- El destacado no muestra cuánto le queda; el diseño pone «Quedan 2 d 14 h».

## Qué construir
1. Destacado: el artículo destacado con su chip de precio y, si sus datos tienen fecha de fin, la cuenta atrás «Quedan N d N h»; sin fecha, no se muestra reloj.
2. Debajo, rejilla de artículos (2 columnas en móvil, 5 en escritorio) con los 4 estados del diseño: precio, COMPRADO, EQUIPADO y bloqueado por nivel («NIVEL N» con candado). El botón dice siempre lo que pasará al pulsarlo.
3. Escritorio: panel «Tu equipo» con el reverso, marco y avatar equipados.
4. Las pestañas Reversos, Marcos y Avatares usan la misma rejilla filtrada.
5. El aviso «Todo es cosmético…» se mantiene.

## Alcance y camino
Pantalla de Tienda. Si hace falta, el servidor añade la fecha de fin opcional del destacado a sus datos.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Estados:** test: un artículo se pinta con precio, COMPRADO, EQUIPADO o bloqueado según el jugador.
- **Rejilla en Destacado:** test: Destacado muestra el destacado y la rejilla.
- **Tu equipo:** test: a 1280 px se ve el panel con lo equipado.
- **Compra:** los tests de compra y equipar cosméticos (v0.6/46) siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png`, `docs/design/rediseno/tienda-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
v0.6/46, v0.6/51. Los sobres por expansión los trata v0.6/68.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: composición nueva con un dato opcional, sin cambio de economía.

## Fuera de alcance
Precios y artículos nuevos (decisión de producto) y los sobres por expansión (v0.6/68).
