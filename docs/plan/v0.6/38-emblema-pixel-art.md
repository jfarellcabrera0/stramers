---
{"scheduling": {"version": 1, "id": "v0.6/38", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 38, "tier": "M", "dependencies": [], "domains": ["TND", "PLT"], "paths": ["resources/js/Components/Shop/", "resources/js/data/expansions/"], "hotspots": []}}
---
# Unidad v0.6/38: El sobre se parece a la imagen: emblema en pixel art a color, bordes dentados y degradado con escaneo

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-38-emblema-pixel-art`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. El emblema de la expansión es pixel art a color de 24×24 (el monitor de la imagen), grande dentro del medallón, no un trazado de una sola tinta. El manifiesto admite una rejilla de colores o una imagen.
2. Bordes dentados arriba y abajo, degradado de los tres colores con líneas de escaneo, «SET BASE» y el nombre como en la imagen.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Emblema:** el sobre Directo pinta el monitor a color y ocupa al menos la mitad del medallón.
- **Manifiesto:** una expansión con emblema de una sola tinta sigue funcionando.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/sobres.png` `docs/design/rediseno/apertura.png` `docs/design/rediseno/apertura-movil.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Lo de GAP-095 pendiente de decisión y cualquier cambio de paleta (GAP-096).
