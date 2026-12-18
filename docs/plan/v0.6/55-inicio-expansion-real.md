---
{"scheduling": {"version": 1, "id": "v0.6/55", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 55, "tier": "M", "dependencies": [], "domains": ["CAT", "PLT"], "paths": ["resources/js/Components/Home/", "resources/js/Pages/Menu.vue", "resources/js/data/expansions/", "app/Http/Controllers/"], "hotspots": []}}
---
# Unidad v0.6/55: Inicio anuncia solo expansiones que existen, con su panel, el foco y la fila de sobres

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-55-inicio-expansion-real`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión en producción de la persona responsable el 2026-12-18, comparada con la maqueta del rediseño.

## Qué construir
1. Cuando no hay sobres sin abrir, Inicio anuncia la expansión más reciente **que tenga cartas en el catálogo** (hoy, Directo). Glitch, Maratón y Subs, que solo existen en `resources/js/data/expansions/`, no se anuncian como disponibles.
2. Al lado del sobre destacado (escritorio) o bajo él (móvil), el panel de la maqueta: «Expansión NN · gratis», nombre y botón ABRIR AHORA si hay sobre de esa expansión, o el texto de anuncio si no.
3. Foco magenta bajo el sobre con la intensidad de `menu.png` (cono visible, no un degradado tenue).
4. Fila de los sobres sin abrir por expansión, cada uno con su contador ×N, como en `menu.png`.
5. Cada sobre lleva el emblema de su expansión (el de Glitch es el rayo de la maqueta, no tres barras).

## Alcance y camino
Copiar la composición de la imagen con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096). Solo cambia lo visual y qué expansión se anuncia: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (GAP-096):
- **Solo reales:** test: con una expansión de datos sin cartas en el catálogo, Inicio no la anuncia; anuncia la más reciente con cartas.
- **Panel:** test de los dos estados (con sobre: ABRIR AHORA; sin sobre: anuncio).
- **Fila:** test: un sobre por expansión con su contador.
- **Sin regresión:** los tests de v0.6/49 y GAP-090 siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes; si Inicio necesita saber qué expansiones tienen cartas, el controlador lo añade como prop nueva.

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
