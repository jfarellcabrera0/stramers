---
{"scheduling": {"version": 1, "id": "v0.6/33", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 33, "tier": "M", "dependencies": [{"task": "v0.6/22", "gate": "start"}], "domains": ["PRG", "COL", "PLT"], "paths": ["resources/js/Pages/Profile/", "app/Http/Controllers/", "database/migrations/"], "hotspots": []}}
---
# Unidad v0.6/33: Perfil como tarjeta de jugador: estadísticas, cartas favoritas e insignias

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-33-perfil-tarjeta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Social (1 · Perfil) y SocialPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Cartel con avatar, nick, nivel y barra.
2. Cuatro cifras: partidas, victorias, % de victorias y racha.
3. Tres cartas favoritas que elige el jugador entre las suyas (dato nuevo por jugador) y que ven sus amigos.
4. Insignias: los logros conseguidos en color y los que faltan con candado.
5. EDITAR PERFIL y AJUSTES.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
PRG, COL, PLT.

## Rutas afectadas
- `resources/js/Pages/Profile/` (existente o planificada)
- `app/Http/Controllers/` (existente o planificada)
- `database/migrations/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Cifras:** se ven partidas, victorias, porcentaje y racha del jugador.
- **Favoritas:** elige hasta 3 cartas que tiene y se guardan; un amigo las ve en su perfil.
- **Insignias:** conseguidas en color, pendientes con candado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Social (1 · Perfil) y SocialPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/social.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Cifras».

## Definition of Done
- [ ] Test «Cifras»
- [ ] Test «Favoritas»
- [ ] Test «Insignias»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
