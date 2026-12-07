---
{"scheduling": {"version": 1, "id": "v0.4/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "M", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Layouts/AppShell.vue", "resources/js/Components/Nav/", "resources/js/Pages/", "resources/js/Pages/More.vue", "routes/web.php"], "hotspots": ["resources/js/Layouts/", "routes/web.php"]}}
---
# Unidad v0.4/01: Tracer: todas las pantallas tienen cabecera común y barra inferior de 5 pestañas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-01-tracer-cabecera-y-barra`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
La navegación nueva de punta a punta: un layout con cabecera (título, monedas y campana) y barra inferior (Inicio, Colección, Tienda, Amigos y Más) que usan todas las pantallas salvo la partida. «Más» empieza como una lista con los enlaces que hoy están en el menú.

## Alcance y camino
Layout, componentes y migración de cada página al layout. Ni Inicio ni Colección cambian todavía de contenido.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Layouts/AppShell.vue`: cabecera fija y barra inferior (planificada)
- `resources/js/Components/Nav/`: TabBar, TopBar, iconos (planificada)
- `resources/js/Pages/`: cada página pasa a AppShell (salvo la partida) (existente)
- `resources/js/Pages/More.vue`: pantalla «Más» mínima (enlaces actuales) (planificada)
- `routes/web.php`: GET /mas (existente)

## Criterios de aceptación
- **CAP20-F02-AC01:** Dada cualquier pantalla del juego salvo la partida y el tutorial, entonces hay una barra fija abajo con 5 pestañas: Inicio, Colección, Tienda, Amigos y Más. La pestaña activa está resaltada, cada pestaña mide al menos 44 px de alto y la barra respeta la zona segura del teléfono.
- **CAP20-F03-AC01:** Dada cualquier pantalla con barra inferior, entonces tiene una cabecera fija con el título de la pantalla, el saldo de monedas y la campana de notificaciones con su contador. Las pantallas de segundo nivel (por ejemplo, editar un mazo o una conversación) tienen además un botón «Atrás».

## Contratos de implementación
La pestaña activa se calcula por ruta. La campana reutiliza el componente de notificaciones (v0.1/20 y 23).

## Ajustes y glosario
Barra inferior, Inicio.

## Diseño
docs/design/estilo.md, sección v0.4 «Navegación».

## Relaciones y prerrequisitos
OQ-027 (resuelta).

## Primer checkpoint
Falla primero `test_CAP20_F02_AC01_paginas_del_juego_usan_app_shell` (Feature con Inertia: todas las páginas del juego declaran el layout, salvo la partida).

## Definition of Done
- [ ] test_CAP20_F02_AC01_paginas_del_juego_usan_app_shell_salvo_partida_y_tutorial
- [ ] Vitest: CAP20_F02_AC01 la pestaña activa sale de la ruta
- [ ] Vitest: CAP20_F03_AC01 la cabecera muestra título, monedas y contador, y «Atrás» en segundo nivel
- [ ] Prueba manual a 360 y 390 px, con capturas en el PR (GAP-004).
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: toca todas las páginas, pero solo en la capa de presentación.

## Fuera de alcance
Contenido nuevo de Inicio, Colección y Más.
