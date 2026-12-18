---
{"scheduling": {"version": 1, "id": "v0.6/54", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 54, "tier": "S", "dependencies": [], "domains": ["PRG", "PLT"], "paths": ["resources/js/Pages/Missions/"], "hotspots": []}}
---
# Unidad v0.6/54: Las misiones se ven bien en móvil: título en una línea, progreso y RECOGER sin solaparse

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-54-misiones-maqueta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. Cada misión es una fila: título en una o dos líneas a todo el ancho (no partido palabra a palabra), barra de progreso con «N/M», recompensa con su icono y el botón a la derecha.
2. El botón tiene estados claros: RECOGER (lima, solo si está completa), progreso apagado si no, y RECOGIDA después.
3. El botón nunca tapa el progreso ni la recompensa.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Maqueta:** a 360 y 390 px, ningún título se parte en más de dos líneas y el botón no se superpone a otro elemento.
- **Estados:** test para incompleta, completa y recogida.
- **Sin regresión:** los tests de v0.6/45 siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png`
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
