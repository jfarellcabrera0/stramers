---
{"scheduling": {"version": 1, "id": "v0.6/29", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 29, "tier": "S", "dependencies": [{"task": "v0.6/22", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/js/Pages/Settings/"], "hotspots": []}}
---
# Unidad v0.6/29: Los ajustes usan interruptores como en el diseño

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-29-ajustes-con-interruptores`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Menú · móvil (3 · Ajustes). Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Cada ajuste es una fila con título, descripción e interruptor (role switch), en lugar de los botones SÍ/NO.
2. PROBAR VIBRACIÓN con borde discontinuo.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/js/Pages/Settings/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Interruptores:** cada ajuste es un `role="switch"` con `aria-checked` y se puede tocar en toda la fila.
- **Sin regresión:** los tests de v0.6/09 siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Menú · móvil (3 · Ajustes). Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/menu-movil.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Interruptores».

## Definition of Done
- [ ] Test «Interruptores»
- [ ] Test «Sin regresión»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
