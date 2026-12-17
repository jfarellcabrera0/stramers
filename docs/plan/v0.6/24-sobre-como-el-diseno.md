---
{"scheduling": {"version": 1, "id": "v0.6/24", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 24, "tier": "M", "dependencies": [], "domains": ["TND", "PLT"], "paths": ["resources/js/Components/Shop/", "resources/js/data/expansions/"], "hotspots": []}}
---
# Unidad v0.6/24: El sobre se dibuja como en el diseño: emblema de la expansión, medallón, grapado y pie

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-24-sobre-como-el-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Sobres y expansiones, Apertura de sobre. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. El sobre del set base «Directo» lleva el emblema del monitor de 24×24 del diseño (hoy es un círculo provisional).
2. Medallón octogonal, grapado de onda cuadrada, titular, pie «5 CARTAS» con el color de la mejor rareza, flotación, brillo cada 3 s, inclinación al pasar el ratón y aplastado al pulsar, como en «Sobres y expansiones».
3. Se usa el mismo componente en Inicio, Tienda y la apertura.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
TND, PLT.

## Rutas afectadas
- `resources/js/Components/Shop/` (existente o planificada)
- `resources/js/data/expansions/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Emblema:** el sobre Directo muestra el emblema del monitor, no un círculo.
- **Aspecto:** medida 240×344, grapado arriba y abajo, contorno de 3 px y pie «5 CARTAS».
- **Estados:** reposo, hover (1,07 y 2,5°), pulsado (0,97) y NUEVO en magenta; sin animación con movimiento reducido.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Sobres y expansiones, Apertura de sobre. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/sobres.png` `docs/design/rediseno/apertura.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Emblema».

## Definition of Done
- [ ] Test «Emblema»
- [ ] Test «Aspecto»
- [ ] Test «Estados»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
