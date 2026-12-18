---
{"scheduling": {"version": 1, "id": "v0.6/56", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 56, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Components/Pixel/", "resources/css/"], "hotspots": []}}
---
# Unidad v0.6/56: El fondo de ciudad tiene la profundidad de la maqueta: capas, siluetas y ventanas de colores

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-56-fondo-ciudad-detallada`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión en producción de la persona responsable el 2026-12-18, comparada con la maqueta del rediseño.

## Qué construir
1. La ciudad del fondo (`NightSky`) tiene al menos dos capas de edificios a distinta altura y tono, con siluetas variadas (antenas, tejados escalonados).
2. Ventanas encendidas en amarillo, cian y magenta, repartidas de forma irregular y estable (misma semilla en cada carga).
3. Degradado morado sobre el horizonte, como en `menu.png`.
4. Con `prefers-reduced-motion` no hay parpadeo de ventanas.

## Alcance y camino
Copiar la composición de la imagen con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096). Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (GAP-096):
- **Capas:** test: el fondo pinta dos capas de edificios y ventanas de tres colores.
- **Estable:** test: dos montajes dan la misma ciudad.
- **Rendimiento:** el fondo no añade más de un elemento por edificio en el DOM (SVG o canvas), sin animaciones continuas con movimiento reducido.
- **Sin regresión:** los tests de v0.6/50 siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/menu.png`, `docs/design/rediseno/menu-movil.png`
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
