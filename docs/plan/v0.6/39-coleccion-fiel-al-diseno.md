---
{"scheduling": {"version": 1, "id": "v0.6/39", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 39, "tier": "M", "dependencies": [{"task": "v0.6/30", "gate": "start"}], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Collection/", "resources/js/Components/Card/"], "hotspots": []}}
---
# Unidad v0.6/39: La colección se parece a la imagen: rejilla alineada con siluetas del tamaño de una carta

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-39-coleccion-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/30](30-coleccion-con-progreso-y-ficha.md) (start).
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. Las cartas que no se tienen son siluetas oscuras del mismo tamaño y forma que una carta, con el retrato en negro y «?», sin borde de rareza.
2. Rejilla de 3 columnas en móvil y 5 en escritorio, con la ficha a la derecha en escritorio.
3. Contador de copias (×2) y NUEVA como en la imagen.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Alineación:** en una fila mezclada de cartas que se tienen y que no, todas miden lo mismo.
- **Silueta:** no deja ver la rareza.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png` `docs/design/rediseno/coleccion-pc.png`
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
