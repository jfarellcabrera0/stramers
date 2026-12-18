---
{"scheduling": {"version": 1, "id": "v0.6/53", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 53, "tier": "L", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/"], "hotspots": []}}
---
# Unidad v0.6/53: La partida en móvil se parece a la imagen: cartas en la mesa, retratos, gemas y FIN DE TURNO

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-53-partida-movil-fiel`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. Arriba, el rival como retrato pequeño con sus viewers en un chip (♥24) y su mazo/mano como reversos; abajo, el jugador igual, junto a la fila de gemas de bits.
2. Las unidades de la mesa son cartas con su arte, nombre, ataque y vida (como en la imagen), no huecos vacíos de borde discontinuo; los huecos libres solo se marcan cuando se puede jugar en ellos («Toca el hueco para jugarla»).
3. Cinta TU TURNO / ATACANDO entre las dos mesas.
4. Mano en abanico en la zona del pulgar; la carta elegida sube y se ilumina; mantener pulsado la amplía con su texto completo.
5. FIN DE TURNO oscuro de 160×64 que late solo cuando no quedan jugadas; sustituye al botón rojo «Pasar turno».
6. Rastro punteado de ataque desde la criatura al objetivo.
7. Fondo con la retícula del diseño en vez del gris liso; el ticker del chat y el escenario no restan sitio a la mesa (el escenario solo se ve si existe).

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Mesa:** con unidades jugadas, cada una muestra arte, nombre, ataque y vida.
- **Pulgar:** a 390×844, mano, bits y FIN DE TURNO quedan en el tercio inferior y no hay desplazamiento.
- **FIN DE TURNO:** late solo cuando no quedan jugadas posibles.
- **Sin cambios de reglas:** los tests del motor siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/partida-movil.png` `docs/design/rediseno/partida.png` `docs/design/rediseno/partida-clasica.png`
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
