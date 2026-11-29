---
{"scheduling": {"version": 1, "id": "v0.1/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [{"task": "v0.1/01", "gate": "start"}], "domains": ["PLT", "IDN"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Layouts/GameLayout.vue", "resources/js/Components/Pixel/", "resources/css/app.css", "routes/web.php", "config/fortify.php", "tests/Feature/Menu/MenuTest.php"], "hotspots": ["routes/web.php", "resources/js/Pages/Menu.vue", "config/fortify.php"]}}
---
# Unidad v0.1/02: Tras iniciar sesión, el jugador llega al menú principal retro con su nick

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-02-menu-principal`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/01](01-tracer-catalogo.md) (start).

## Qué construir
El menú principal sustituye al dashboard de Jetstream. Muestra el nick (mientras no exista la unidad 04 se muestra `name`), el acceso «Catálogo» (la única función que existe hasta ahora), el perfil y «Cerrar sesión». Introduce el layout y los componentes retro que reutilizan las demás pantallas.

## Alcance y camino
Rutas, layout, página y estilos. No crea datos nuevos.

## Dominios afectados
PLT (Plataforma), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Menu.vue`: menú principal (planificada)
- `resources/js/Layouts/GameLayout.vue`: layout retro compartido (planificada)
- `resources/js/Components/Pixel/`: PixelButton, Chip, Panel (planificada)
- `resources/css/app.css`: tokens del estilo (existente)
- `routes/web.php`: GET /menu; /dashboard y la redirección tras iniciar sesión apuntan a /menu (existente)
- `config/fortify.php`: home → /menu (existente)
- `tests/Feature/Menu/MenuTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP07-F01-AC01:** Dado un jugador que inicia sesión, cuando entra, entonces llega al menú principal (no al dashboard de Jetstream), que muestra su nick y los accesos a las funciones disponibles.
- **CAP07-F01-AC02:** Dada una función que todavía no existe en la aplicación, entonces el menú principal no muestra su acceso.
- **CAP07-F01-AC03:** Dada una pantalla de 600 px de ancho o menos, entonces el menú principal no tiene desplazamiento horizontal y sus botones miden al menos 44 px de alto.
- **CAP01-F01-AC04:** Dado un jugador con sesión iniciada, cuando cierra sesión desde el menú principal, entonces vuelve a la pantalla de bienvenida.
- **CAP01-F02-AC02:** Dado un visitante sin sesión, cuando abre cualquier pantalla del juego (menú, catálogo, colección, mazos, tienda, partida, amigos o mensajes), entonces se le redirige al inicio de sesión.

## Contratos de implementación
Los accesos del menú salen de una lista declarativa en `Menu.vue`, con una entrada por función. Cada unidad posterior añade su entrada, que solo se muestra si su ruta existe (`route().has(...)`), y así se cumple CAP07-F01-AC02. Esta lista es un contrato compartido.

## Ajustes y glosario
Menú principal, Nick, Jugador.

## Diseño
`docs/design/estilo.md`. Primero móvil (390 px) y después escritorio.

## Relaciones y prerrequisitos
OQ-009 (las funciones de Jetstream se quedan). La unidad 04 cambia `name` por `nick` en el menú.

## Primer checkpoint
Falla primero `test_CAP07_F01_AC01_login_redirige_a_menu`, porque hoy redirige a /dashboard. El camino mínimo es la ruta, la configuración de Fortify y una página vacía.

## Definition of Done
- [ ] test_CAP07_F01_AC01_login_redirige_a_menu_y_muestra_nick
- [ ] test_CAP07_F01_AC02_no_muestra_accesos_sin_ruta
- [ ] test_CAP07_F01_AC03_sin_scroll_horizontal_y_botones_44px (Playwright o una comprobación de estilos; si no hay herramienta, prueba manual documentada en el PR y GAP)
- [ ] test_CAP01_F01_AC04_cerrar_sesion_vuelve_a_bienvenida
- [ ] test_CAP01_F02_AC02_rutas_del_juego_redirigen_a_login (catálogo y menú)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: sin persistencia, pero introduce el layout y la lista de accesos que usarán las demás unidades.

## Fuera de alcance
Saldo de monedas, mazo seleccionado, notificaciones y amigos (cada uno llega con su unidad).
