---
{"scheduling": {"version": 1, "id": "v0.6/71", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 71, "tier": "M", "dependencies": [], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Collection/", "resources/js/Components/Collection/", "resources/js/Components/Card/CardDetail.vue", "resources/js/Components/Nav/SubTabs.vue"], "hotspots": []}}
---
# Unidad v0.6/71: Colección con CARTAS y MAZOS, filtros desplegables en una fila, progreso fino por expansión y ficha siempre llena

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-71-coleccion-filtros-y-ficha`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- Hay tres subpestañas (Cartas, Catálogo, Mazos); el diseño tiene dos: CARTAS | MAZOS.
- El progreso va dentro de un panel grande; el diseño usa barras finas en fila, una por expansión, y un chip «N/M» junto al título.
- Los filtros son un buscador y tres botones anchos («Todas las expansiones»…), que en el móvil ocupan tres filas; el diseño usa EXPANSIÓN ▾, RAREZA ▾, COSTE ▾ y una lupa en una fila.
- En escritorio la ficha empieza vacía («Elige una carta para ver su ficha»); el diseño la muestra siempre con una carta.

## Qué construir
1. Subpestañas CARTAS | MAZOS. Las cartas que no tienes ya salen como siluetas en CARTAS; el catálogo completo sigue en su ruta y se llega desde la ficha o un enlace, sin subpestaña propia.
2. Chip «N/M» junto al título y una barra fina por expansión con «Nombre N/M».
3. Filtros: tres desplegables compactos y un botón de lupa que despliega el buscador, todo en una fila a 390 px.
4. Escritorio: la ficha muestra desde el principio la primera carta de la rejilla (o la última elegida) en grande, con rareza, expansión, copias y AÑADIR AL MAZO.
5. Insignias de la rejilla: «×N» de copias y «NUEVA» como en el diseño.

## Alcance y camino
Pantalla de Colección y su ficha. Sin cambios de reglas de copias ni del catálogo.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Subpestañas:** test: Colección muestra solo CARTAS y MAZOS; `/catalogo` sigue respondiendo.
- **Filtros en una fila:** test: a 390 px los tres desplegables y la lupa caben en una fila.
- **Ficha llena:** test: a 1280 px la ficha muestra una carta al cargar.
- **Sin regresión:** los tests de Colección, filtros y copias (v0.6/30, 39, 43) siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png`, `docs/design/rediseno/coleccion-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP02-F02, CAP04-F01, v0.6/30, v0.6/39.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: composición y navegación de una pantalla, sin persistencia.

## Fuera de alcance
Cambiar qué cartas se pueden conseguir y las reglas de copias.
