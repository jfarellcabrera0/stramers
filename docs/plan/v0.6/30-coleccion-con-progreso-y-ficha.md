---
{"scheduling": {"version": 1, "id": "v0.6/30", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 30, "tier": "L", "dependencies": [{"task": "v0.6/22", "gate": "start"}, {"task": "v0.6/26", "gate": "start"}], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Collection/", "resources/js/Components/Card/"], "hotspots": []}}
---
# Unidad v0.6/30: Colección con progreso por expansión, filtros, siluetas y ficha de carta

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-30-coleccion-con-progreso-y-ficha`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start), [v0.6/26](26-cartas-con-fondo-vivo.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Economía (2 · Colección y 3 · Detalle de carta) y ColeccionPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Recuento total («142/200») y barra de progreso por expansión.
2. Filtros por expansión, rareza y coste, y búsqueda.
3. Rejilla de tres columnas con todas las cartas: las que faltan como silueta.
4. Ficha de carta: carta grande, expansión, texto y AÑADIR AL MAZO (al mazo seleccionado) en el pulgar; en escritorio, panel a la derecha.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
COL, PLT.

## Rutas afectadas
- `resources/js/Pages/Collection/` (existente o planificada)
- `resources/js/Components/Card/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Progreso:** se ve el recuento total y el de cada expansión.
- **Filtros:** filtrar por rareza deja solo esa rareza.
- **Siluetas:** las cartas que no tiene se ven como silueta y no se pueden añadir.
- **Añadir:** desde la ficha, AÑADIR AL MAZO la añade al mazo seleccionado si cabe (reglas actuales de mazo).

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Economía (2 · Colección y 3 · Detalle de carta) y ColeccionPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/economia.png` `docs/design/rediseno/coleccion-pc.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Progreso».

## Definition of Done
- [ ] Test «Progreso»
- [ ] Test «Filtros»
- [ ] Test «Siluetas»
- [ ] Test «Añadir»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier L.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
