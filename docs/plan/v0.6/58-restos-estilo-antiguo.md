---
{"scheduling": {"version": 1, "id": "v0.6/58", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 58, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Pages/Messages/", "resources/js/Pages/Decks/", "resources/js/Components/Card/CardDetail.vue", "resources/js/Components/Decks/", "resources/js/Components/Notifications/"], "hotspots": []}}
---
# Unidad v0.6/58: Quedan fuera los rojos y estilos de la versión anterior en Mensajes, Mazos, ficha de carta y avisos

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-58-restos-estilo-antiguo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión en producción de la persona responsable el 2026-12-18, comparada con la maqueta del rediseño.

## Qué construir
1. Revisar `Pages/Messages/Conversation.vue`, `Pages/Decks/Builder.vue`, `Components/Card/CardDetail.vue`, `Components/Decks/DeckCurve.vue`, `Components/Decks/DeckRow.vue` y `Components/Notifications/Bell.vue`.
2. Las acciones principales usan el lima de `PixelButton primary`; las secundarias, el estilo de panel. El rojo (`live`) queda solo para lo que significa peligro o «en directo» (borrar, abandonar, contador de no leídos).
3. Sin cambios de comportamiento.

## Alcance y camino
Copiar la composición de la imagen con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096). Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (GAP-096):
- **Sin rojos de acción:** test por componente: la acción principal no usa `bg-live`.
- **Peligro sigue en rojo:** borrar mazo y abandonar mantienen su estilo de peligro.
- **Sin regresión:** los tests existentes de esos componentes siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/mazos-pc.png`, `docs/design/rediseno/coleccion-pc.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de paleta, clasificatoria y rangos (`LATER.md`), funciones que la maqueta muestra y no existen, y cualquier cambio de reglas o cifras.
