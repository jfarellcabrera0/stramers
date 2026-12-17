---
{"scheduling": {"version": 1, "id": "v0.6/18", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 18, "tier": "M", "dependencies": [{"task": "v0.6/07", "gate": "start"}, {"task": "v0.6/09", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/js/Components/Nav/", "resources/js/Layouts/AppShell.vue", "resources/js/Pages/More/", "tests/Feature/"], "hotspots": ["resources/js/Components/Nav/tabs.js"]}}
---
# Unidad v0.6/18: La barra inferior pasa a 4 pestañas: Sobres, Colección, Mazos y Ajustes

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-18-barra-de-4-pestanas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/07](07-menu-principal.md) (start); [v0.6/09](09-ajustes-de-comodidad.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Menú · móvil («Navegación inferior: 4 pestañas de 88×64 px con icono y texto»). Decisión de la persona responsable del 2026-12-17 de hacer la barra de 4 pestañas (GAP-092, GAP-094).

## Qué construir
1. `TABS` pasa a 4 pestañas con icono y texto: **Sobres**, **Colección**, **Mazos** y **Ajustes**, de al menos 88×64 px.
2. Reparto de lo que hoy cuelga de las 5 pestañas (defecto de GAP-094, a confirmar antes de `agent:todo`):
   - **Sobres:** la Tienda y los sobres sin abrir (`/tienda`).
   - **Colección:** «Mis cartas» y «Catálogo».
   - **Mazos:** «Mis mazos» (`/mazos`).
   - **Ajustes:** la pantalla de ajustes de v0.6/09 y debajo lo que hoy agrupa «Más»: Amigos y mensajes, Logros, Mi perfil, Cuenta, Tutorial, Cerrar sesión y Administrar cartas.
   - **Inicio** (el menú con JUGAR) deja de ser pestaña: se llega con el logo de la barra superior y es la pantalla tras entrar.
3. Las rutas no cambian: solo la pestaña activa que les corresponde.

## Alcance y camino
Solo navegación. Sin pantallas nuevas ni cambios de servidor.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/js/Components/Nav/tabs.js` (existente)
- `resources/js/Components/Nav/TabBar.vue` (existente)
- `resources/js/Components/Nav/TopBar.vue`: el logo lleva al menú (existente)
- `resources/js/Pages/Settings/Index.vue` o `Pages/More/`: agrupa lo de «Más» (existente)

## Criterios de aceptación
CAP20-F02-AC01 y AC03 dicen 5 pestañas y «Más» (GAP-094). Criterios locales:
- **Cuatro pestañas:** dada cualquier pantalla salvo la partida y el tutorial, entonces la barra tiene Sobres, Colección, Mazos y Ajustes, cada una de al menos 88×64 px, y respeta la zona segura.
- **Activa por ruta:** `/tienda` activa Sobres, `/coleccion` y `/catalogo` Colección, `/mazos` Mazos, y `/ajustes`, `/mas`, `/amigos`, `/mensajes`, logros, perfiles, cuenta y administración activan Ajustes.
- **Nada se pierde:** desde Ajustes se llega a Amigos, Logros, Mi perfil, Cuenta, Tutorial, Cerrar sesión y, si es administrador, Administrar cartas.
- **Inicio:** el logo lleva al menú desde cualquier pantalla con barra.

## Contratos de implementación
`activeTab(url)` sigue calculando la pestaña por URL; lo que no es de otra pestaña cuelga de Ajustes.

## Ajustes y glosario
Pestaña. Sin términos nuevos.

## Diseño
Menú · móvil: barra de 4 pestañas con icono y texto, la activa resaltada en lima.

## Relaciones y prerrequisitos
GAP-092, GAP-094. Al fusionar, un PR de documentación ajusta CAP20-F02-AC01 y AC03.

## Primer checkpoint
Falla `GAP094_TAB_AC01 la barra tiene Sobres, Colección, Mazos y Ajustes`.

## Definition of Done
- [ ] Test «Cuatro pestañas»
- [ ] Test «Activa por ruta»
- [ ] Test «Nada se pierde»
- [ ] Test «Inicio»
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Pantallas nuevas, cambiar rutas y el PR de documentación de CAP20.
