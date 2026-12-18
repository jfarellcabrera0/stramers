---
{"scheduling": {"version": 1, "id": "v0.6/26", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 26, "tier": "S", "dependencies": [], "domains": ["COL", "PLT"], "paths": ["resources/js/Components/Card/"], "hotspots": []}}
---
# Unidad v0.6/26: Las cartas fuera de la partida usan los fondos vivos del diseño en lugar del tono apagado

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-26-cartas-con-fondo-vivo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Sistema de carta, Comunes, Raras, Épicas y Legendarias. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. En Colección, Catálogo, Tienda y apertura, el retrato lleva el fondo radial de su categoría (violeta, rojo, amarillo, verde) como en el diseño, sin el filtro apagado actual.
2. Las cartas que no se tienen se ven como silueta oscura con «?» (lo usa v0.6/30).

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
COL, PLT.

## Rutas afectadas
- `resources/js/Components/Card/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Fondo vivo:** una carta que se tiene se ve con el fondo de su categoría, sin filtro.
- **Contraste:** se mantiene 4,5:1 en textos (CAP21-F01-AC01).

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Sistema de carta, Comunes, Raras, Épicas y Legendarias. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/sistema-de-carta.png` `docs/design/rediseno/comunes.png` `docs/design/rediseno/raras.png` `docs/design/rediseno/epicas.png` `docs/design/rediseno/legendarias.png` `docs/design/rediseno/invocaciones.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Fondo vivo».

## Definition of Done
- [ ] Test «Fondo vivo»
- [ ] Test «Contraste»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
