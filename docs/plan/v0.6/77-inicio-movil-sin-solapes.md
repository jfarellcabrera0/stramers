---
{"scheduling": {"version": 1, "id": "v0.6/77", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 77, "tier": "S", "dependencies": [{"task": "v0.6/71", "gate": "integration"}], "domains": ["PLT", "TND"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/"], "hotspots": []}}
---
# Unidad v0.6/77: En Inicio nada queda tapado por JUGAR en el móvil y la columna de escritorio cabe en pantalla

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-77-inicio-movil-sin-solapes`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** v0.6/71 (integration).
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- Móvil (390×844): JUGAR fijo se monta sobre el panel de la expansión y sobre la tarjeta del tutorial; el texto «TUTORIAL» asoma por detrás.
- La tarjeta de perfil de arriba (nivel, XP, «V 0 · D 0», monedas) es mucho más grande que el chip «[TU NOMBRE]» del diseño.
- Falta «Toca el sobre para abrirlo» bajo el sobre.
- Escritorio (1280×800): con la tarjeta del tutorial y el selector de mazo, la lista de secciones se sale por abajo y se monta sobre la ciudad.

## Qué construir
1. Móvil: el contenido tiene margen inferior igual al alto de JUGAR más la barra, para que nada quede detrás; JUGAR queda justo sobre las pestañas.
2. Cabecera compacta como el diseño: chip con avatar y nick (abre el perfil); nivel, XP y récord pasan al perfil (v0.6/71).
3. Bajo el sobre destacado, «Toca el sobre para abrirlo» si hay sobres sin abrir.
4. Escritorio: la columna izquierda cabe en 1280×800; la tarjeta del tutorial se reduce a una fila con EMPEZAR y SALTAR, y el selector de mazo va dentro de la tarjeta JUGAR.

## Alcance y camino
Pantalla de Inicio. Ninguna opción actual se pierde (CAP20-F01, v0.6/49).

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Sin solapes:** test: a 390×844, al bajar del todo, ningún elemento queda debajo de JUGAR ni de la barra.
- **Escritorio:** test: a 1280×800 la lista de secciones entera es visible sin desplazar.
- **Opciones:** los tests de Inicio (v0.6/49, 55) siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/menu.png`, `docs/design/rediseno/menu-movil.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP20-F01, v0.6/37, 49, 55.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
S: pequeña, una pantalla.

## Fuera de alcance
Nuevas expansiones y el contenido de los sobres.
