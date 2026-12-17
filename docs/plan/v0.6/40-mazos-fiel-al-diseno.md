---
{"scheduling": {"version": 1, "id": "v0.6/40", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 40, "tier": "M", "dependencies": [{"task": "v0.6/31", "gate": "start"}], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Decks/", "resources/js/Components/Decks/"], "hotspots": []}}
---
# Unidad v0.6/40: Mazos y constructor se parecen a la imagen

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-40-mazos-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/31](31-mazos-y-constructor.md) (start).
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. Lista de mazos con emblema, nombre, «20/20 cartas», barra y ACTIVO, y hueco «+ NUEVO MAZO» discontinuo, como en la imagen.
2. Constructor con la curva arriba, filas compactas con número de coste, nombre, rombo de rareza y ×n, AÑADIR CARTAS y GUARDAR MAZO abajo.
3. Se quita «Volver al menú» de Mazos: la barra ya lleva a Inicio.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Lista:** cada mazo muestra emblema, cartas y barra; el activo, ACTIVO.
- **Constructor:** a 390 px, AÑADIR CARTAS y GUARDAR MAZO están en el tercio inferior.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/mazos.png` `docs/design/rediseno/mazos-pc.png`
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
