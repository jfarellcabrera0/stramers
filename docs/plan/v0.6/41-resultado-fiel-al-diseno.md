---
{"scheduling": {"version": 1, "id": "v0.6/41", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 41, "tier": "S", "dependencies": [{"task": "v0.6/32", "gate": "start"}], "domains": ["CMB", "PRG", "PLT"], "paths": ["resources/js/Components/Match/EndOverlay.vue"], "hotspots": []}}
---
# Unidad v0.6/41: El resultado de la partida se parece a la imagen

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-41-resultado-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/32](32-resultado-de-partida.md) (start).
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. VICTORIA o DERROTA grande, «Has ganado en el turno n», tres cifras en recuadros, monedas y experiencia como dos tarjetas con icono, barra de nivel con «n/m».
2. En la derrota, «Lo que te ganó» con la carta pequeña.
3. OTRA PARTIDA o REVANCHA como botón principal ancho y VOLVER AL MENÚ discontinuo debajo.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Composición:** a 390 px se ven título, cifras, recompensas, nivel y los dos botones sin desplazar.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/resultado.png` `docs/design/rediseno/resultado-pc.png`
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
