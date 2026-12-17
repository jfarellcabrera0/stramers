---
{"scheduling": {"version": 1, "id": "v0.6/25", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 25, "tier": "M", "dependencies": [{"task": "v0.6/22", "gate": "start"}, {"task": "v0.6/24", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/"], "hotspots": []}}
---
# Unidad v0.6/25: La pantalla de Inicio sigue el diseño: logo en neón, sobre destacado con foco y JUGAR «Partida rápida»

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-25-inicio-como-el-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start), [v0.6/24](24-sobre-como-el-diseno.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Menú principal y Menú · móvil (1 · Inicio). Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Cabecera con el logo y «STRAMERS» en neón con el lema «El juego de cartas del directo» y el nick.
2. Sobre destacado (el primero sin abrir) bajo un foco, con la ciudad pixelada de fondo, NUEVO y contador; tocarlo lo abre.
3. JUGAR en lima, 358×76 px, con «Partida rápida», justo sobre la barra; el resumen del jugador pasa a ser compacto.
4. En escritorio, la lista de secciones a la izquierda y los sobres a la derecha, como en «Menú principal».

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/js/Pages/Menu.vue` (existente o planificada)
- `resources/js/Components/Home/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Cabecera:** se ve el logo en neón y el lema.
- **Sobre destacado:** con sobres sin abrir, el primero aparece destacado y abrirlo lleva a la apertura; sin sobres, no aparece.
- **JUGAR:** mide al menos 358×76 px en móvil y dice «Partida rápida».
- **Sin desplazamiento horizontal** a 360 y 390 px.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Menú principal y Menú · móvil (1 · Inicio). Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/menu.png` `docs/design/rediseno/menu-movil.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Cabecera».

## Definition of Done
- [ ] Test «Cabecera»
- [ ] Test «Sobre destacado»
- [ ] Test «JUGAR»
- [ ] Test «Sin desplazamiento horizontal»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
