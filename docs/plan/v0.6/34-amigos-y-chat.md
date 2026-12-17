---
{"scheduling": {"version": 1, "id": "v0.6/34", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 34, "tier": "L", "dependencies": [{"task": "v0.6/22", "gate": "start"}], "domains": ["SOC", "PLT"], "paths": ["resources/js/Pages/Friends/", "resources/js/Pages/Messages/", "app/"], "hotspots": []}}
---
# Unidad v0.6/34: Amigos y chat como en el diseño: retar en un toque, respuestas rápidas y cartas compartidas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-34-amigos-y-chat`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Social (2 · Amigos y 3 · Chat) y SocialPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Lista de amigos con RETAR en un toque y acceso al chat.
2. Chat: respuestas rápidas («¡GG!», «¿Revancha?», «Buen mazo»), compartir una carta propia como mensaje y el reto como mensaje con ACEPTAR / AHORA NO.
3. En escritorio, lista, chat y perfil del amigo en tres columnas.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
SOC, PLT.

## Rutas afectadas
- `resources/js/Pages/Friends/` (existente o planificada)
- `resources/js/Pages/Messages/` (existente o planificada)
- `app/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Retar:** desde la lista o el chat, RETAR crea el reto de partida entre amigos de hoy.
- **Respuestas rápidas:** tocar una la envía.
- **Carta compartida:** se ve como carta en el chat del amigo.
- **Reto en el chat:** ACEPTAR lleva a la partida.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Social (2 · Amigos y 3 · Chat) y SocialPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/social.png` `docs/design/rediseno/social-pc.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Retar».

## Definition of Done
- [ ] Test «Retar»
- [ ] Test «Respuestas rápidas»
- [ ] Test «Carta compartida»
- [ ] Test «Reto en el chat»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier L.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
