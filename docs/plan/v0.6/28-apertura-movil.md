---
{"scheduling": {"version": 1, "id": "v0.6/28", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 28, "tier": "M", "dependencies": [{"task": "v0.6/24", "gate": "start"}], "domains": ["TND", "PLT"], "paths": ["resources/js/Components/Shop/PackReveal.vue", "resources/js/Pages/Shop/"], "hotspots": []}}
---
# Unidad v0.6/28: La apertura del sobre en el móvil sigue la pantalla vertical del diseño

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-28-apertura-movil`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/24](24-sobre-como-el-diseno.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Apertura · móvil. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Tres momentos: sobre listo (tocar, deslizar hacia arriba o ABRIR SOBRE), revelar (cinco cartas boca abajo, tocar para voltear, progreso de 5 marcas, REVELAR TODAS) y resultado.
2. Legendaria: destello dorado, rayos y resultado más grande.
3. ABRIR OTRO SOBRE («te quedan n») y A LA COLECCIÓN abajo.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
TND, PLT.

## Rutas afectadas
- `resources/js/Components/Shop/PackReveal.vue` (existente o planificada)
- `resources/js/Pages/Shop/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Tres vías:** tocar el sobre, deslizar hacia arriba o el botón lo abren.
- **Voltear:** cada carta se revela al tocarla y el progreso marca cuántas van.
- **Otro sobre:** con sobres sin abrir, ABRIR OTRO SOBRE dice cuántos quedan.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Apertura · móvil. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/apertura-movil.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Tres vías».

## Definition of Done
- [ ] Test «Tres vías»
- [ ] Test «Voltear»
- [ ] Test «Otro sobre»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
