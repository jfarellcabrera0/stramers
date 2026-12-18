---
{"scheduling": {"version": 1, "id": "v0.6/37", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 37, "tier": "M", "dependencies": [], "domains": ["PLT", "TND"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/", "resources/js/Components/Pixel/"], "hotspots": []}}
---
# Unidad v0.6/37: Inicio se parece a la imagen: lista de secciones con icono, sobre bajo el foco y JUGAR con subtítulo

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-37-inicio-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. Botón de acción con icono, título, subtítulo y flecha («JUGAR / Partida rápida ›») como variante de `PixelButton`.
2. Inicio como la imagen: logo con el emblema, nick arriba, lista de botones con icono (Sobres con contador, Colección, Mazos, Ajustes) y, al lado en escritorio, el sobre bajo el cono de luz sobre la ciudad.
3. El resumen de jugador y la dificultad dejan de ser paneles grandes: la dificultad se elige en un control compacto junto a JUGAR.
4. Chips de monedas: icono y texto en la misma línea.
5. En escritorio, el bloque JUGAR no tapa otros bloques.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Composición:** a 390 y 1280 px, Inicio tiene los elementos de la imagen en el mismo orden.
- **JUGAR:** muestra título y subtítulo, y mide al menos 358×76 px en móvil.
- **Chips:** el icono y el texto de las monedas están en la misma línea.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/menu.png` `docs/design/rediseno/menu-movil.png`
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
