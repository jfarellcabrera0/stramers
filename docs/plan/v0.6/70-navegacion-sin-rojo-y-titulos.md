---
{"scheduling": {"version": 1, "id": "v0.6/70", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 70, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Components/Nav/", "resources/js/Layouts/"], "hotspots": []}}
---
# Unidad v0.6/70: La navegación usa el color de acción y cada pantalla lleva su título grande; en escritorio no hay barra superior

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-70-navegacion-sin-rojo-y-titulos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- El logo «STR» de la cabecera y «STRAMERS» de la barra lateral van en rojo (`text-live`).
- La pestaña activa se marca en rojo en la barra inferior, la lateral y las subpestañas (borde rojo en Cartas/Catálogo/Mazos).
- En escritorio hay una barra superior con «STR + título», monedas y campana; el diseño de escritorio no la tiene: título grande dentro del contenido y saldo abajo en la barra lateral.
- En el móvil, el título va pequeño tras «STR»; el diseño lo pone grande en mayúsculas con un chip a la derecha (saldo, progreso o contador).

## Qué construir
1. La pestaña activa (barra inferior, barra lateral y subpestañas) se marca con el color de acción y su línea, sin rojo.
2. El logo de la barra lateral lleva el icono y «STRAMERS» en el color de texto, como en las imágenes de escritorio.
3. En escritorio se quita la barra superior: cada pantalla pone su título grande al principio del contenido; la campana pasa junto al título o a la barra lateral, sin perder el globo de no leídas.
4. En el móvil, cabecera con el título grande en mayúsculas a la izquierda y el chip de la pantalla a la derecha; «‹ Atrás» se conserva en las de segundo nivel.
5. `--live` se queda solo para lo que significa directo, viewers o peligro (borrar).

## Alcance y camino
Componentes de navegación y layout. Las pantallas solo pasan su título y su chip.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Sin rojo:** test: ningún componente de `Components/Nav/` usa `text-live`, `bg-live` ni `border-live`.
- **Escritorio:** test: a 1280 px no hay barra superior y la pantalla muestra su título; la campana sigue visible con su globo.
- **Móvil:** test: el título de la pantalla va en la cabecera en mayúsculas y «‹ Atrás» aparece en segundo nivel.
- **CAP20-F03:** los tests de la cabecera común siguen en verde o se ajustan sin perder ninguno de sus elementos.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/mapa.png`, `docs/design/rediseno/coleccion-pc.png`, `docs/design/rediseno/tienda-pc.png`, `docs/design/rediseno/economia.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP20-F02, CAP20-F03, v0.6/23, v0.6/42, v0.6/58.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
S: pequeña, sin contrato compartido nuevo.

## Fuera de alcance
El contenido de cada pantalla (unidades 71 a 77).
