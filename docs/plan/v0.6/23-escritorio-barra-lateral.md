---
{"scheduling": {"version": 1, "id": "v0.6/23", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 23, "tier": "M", "dependencies": [{"task": "v0.6/22", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/js/Layouts/AppShell.vue", "resources/js/Components/Nav/"], "hotspots": []}}
---
# Unidad v0.6/23: En escritorio, la navegación es una barra lateral con JUGAR, las 5 secciones, las monedas y Ajustes

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-23-escritorio-barra-lateral`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: TiendaPC, ColeccionPC, MazosPC, ResultadoPC y SocialPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. A partir de 1024 px, la barra inferior se sustituye por una barra lateral fija: logo, botón JUGAR en lima, Inicio, Colección, Tienda, Amigos y Perfil, y abajo el saldo y Ajustes.
2. El contenido ocupa el resto del ancho (sin la columna de móvil centrada).

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/js/Layouts/AppShell.vue` (existente o planificada)
- `resources/js/Components/Nav/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Lateral:** a 1280 px no hay barra inferior y la lateral tiene JUGAR, las 5 secciones, el saldo y Ajustes, con la activa resaltada.
- **Móvil igual:** por debajo de 1024 px se ve la barra inferior de v0.6/22.
- **JUGAR:** el botón lleva a jugar con el mazo seleccionado, igual que en Inicio.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
TiendaPC, ColeccionPC, MazosPC, ResultadoPC y SocialPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/tienda-pc.png` `docs/design/rediseno/coleccion-pc.png` `docs/design/rediseno/mazos-pc.png` `docs/design/rediseno/resultado-pc.png` `docs/design/rediseno/social-pc.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Lateral».

## Definition of Done
- [ ] Test «Lateral»
- [ ] Test «Móvil igual»
- [ ] Test «JUGAR»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
