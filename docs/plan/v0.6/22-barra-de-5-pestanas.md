---
{"scheduling": {"version": 1, "id": "v0.6/22", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 22, "tier": "M", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Components/Nav/", "resources/js/Pages/Settings/", "resources/js/Pages/Profile/", "resources/js/Pages/More.vue"], "hotspots": []}}
---
# Unidad v0.6/22: La barra vuelve a 5 pestañas: Inicio, Colección, Tienda, Amigos y Perfil, con Ajustes dentro de Perfil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-22-barra-de-5-pestanas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Mapa de la app («Cinco pestañas y nada escondido»). Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. `TABS`: Inicio (`/menu`), Colección (cartas y mazos), Tienda (`/tienda`), Amigos (amigos y mensajes) y Perfil. Cada pestaña de al menos 78×64 px con icono y texto.
2. Perfil agrupa el perfil propio, Ajustes (los de v0.6/09), Logros, Cuenta, Tutorial, Cerrar sesión y Administrar cartas. `/mas` y `/ajustes` marcan Perfil.
3. Colección tiene las pestañas internas «Cartas» y «Mazos».
4. Deshace el reparto de v0.6/18 (GAP-094).

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/js/Components/Nav/` (existente o planificada)
- `resources/js/Pages/Settings/` (existente o planificada)
- `resources/js/Pages/Profile/` (existente o planificada)
- `resources/js/Pages/More.vue` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Cinco pestañas:** en cualquier pantalla salvo la partida y el tutorial, la barra tiene Inicio, Colección, Tienda, Amigos y Perfil y respeta la zona segura.
- **Activa por ruta:** `/menu` Inicio; `/coleccion`, `/catalogo` y `/mazos` Colección; `/tienda` Tienda; `/amigos` y `/mensajes` Amigos; perfil, ajustes, logros, cuenta y administración, Perfil.
- **Nada se pierde:** desde Perfil se llega a Ajustes, Logros, Cuenta, Tutorial, Cerrar sesión y, si es administrador, Administrar cartas.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Mapa de la app («Cinco pestañas y nada escondido»). Comparar con capturas a 390 px y 1280 px.

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Cinco pestañas».

## Definition of Done
- [ ] Test «Cinco pestañas»
- [ ] Test «Activa por ruta»
- [ ] Test «Nada se pierde»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.
