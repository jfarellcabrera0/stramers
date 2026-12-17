---
{"scheduling": {"version": 1, "id": "v0.6/27", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 27, "tier": "L", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/match.css"], "hotspots": []}}
---
# Unidad v0.6/27: La mesa de la partida sigue el diseño: retratos de canal, cartas compactas, bits en gemas y mano en abanico

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-27-partida-como-el-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Partida y game feel, Partida · estética clásica y Partida · móvil. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Cada canal se ve como un retrato con su vida (viewers) en lugar del bloque «Canal rival» con la lista de viewers.
2. Unidades de la mesa como cartas compactas con retrato, daño y vida; huecos libres con borde discontinuo.
3. Bits como fila de gemas («BITS 5/8»), FIN DE TURNO en el lugar del diseño, mano en abanico abajo.
4. En móvil, la disposición vertical de «Partida · móvil»: rival y mesa arriba, TU TURNO en medio, mano, bits y FIN DE TURNO en el tercio inferior.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
CMB, PLT.

## Rutas afectadas
- `resources/js/Pages/Match/` (existente o planificada)
- `resources/js/Components/Match/` (existente o planificada)
- `resources/css/match.css` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Retratos:** se ven los retratos de los dos canales con su vida.
- **Bits:** se ven como gemas con «BITS n/m».
- **Disposición móvil:** a 390 px, mano, bits y FIN DE TURNO están en el tercio inferior.
- **Sin regresión:** los tests de CAP11, CAP19 y v0.6/01–08 siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Partida y game feel, Partida · estética clásica y Partida · móvil. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/partida.png` `docs/design/rediseno/partida-clasica.png` `docs/design/rediseno/partida-movil.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Retratos».

## Definition of Done
- [ ] Test «Retratos»
- [ ] Test «Bits»
- [ ] Test «Disposición móvil»
- [ ] Test «Sin regresión»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier L.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
