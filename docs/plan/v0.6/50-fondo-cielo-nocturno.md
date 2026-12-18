---
{"scheduling": {"version": 1, "id": "v0.6/50", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 50, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Layouts/", "resources/js/Components/Pixel/", "resources/css/"], "hotspots": []}}
---
# Unidad v0.6/50: Fondo de cielo nocturno con estrellas y ciudad en las pantallas del juego

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-50-fondo-cielo-nocturno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. Componente de fondo reutilizable: degradado violeta de noche, estrellas de píxel que parpadean despacio y silueta de ciudad con ventanas encendidas en la parte de abajo (ver `menu.png`, `menu-movil.png` y `sobres.png`).
2. Lo usan Inicio y Sobres con la ciudad visible; el resto de pantallas del `AppShell` lleva solo el cielo con estrellas, discreto, para no restar legibilidad.
3. Con `prefers-reduced-motion` o «Reducir movimiento», las estrellas no parpadean.
4. Queda detrás de todo (no recibe toques) y no tapa la barra de pestañas ni las zonas seguras.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Fondo:** Inicio muestra estrellas y ciudad; otra pantalla del shell, solo estrellas.
- **Movimiento:** con movimiento reducido no hay animación.
- **Contraste:** el texto de las pantallas sigue cumpliendo el contraste de `docs/design/estilo.md`.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/menu-movil.png` `docs/design/rediseno/menu.png` `docs/design/rediseno/sobres.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de paleta, clasificatoria y rangos (`LATER.md`), y cualquier cambio de reglas o cifras.
