---
{"scheduling": {"version": 1, "id": "v0.6/57", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 57, "tier": "M", "dependencies": [], "domains": ["SOC", "PLT"], "paths": ["resources/js/Pages/Friends/", "resources/js/Pages/Messages/", "resources/js/Components/Social/"], "hotspots": []}}
---
# Unidad v0.6/57: Amigos sigue la maqueta social: lista con estado, chat y ficha del amigo, en violeta y lima

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-57-amigos-maqueta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión en producción de la persona responsable el 2026-12-18, comparada con la maqueta del rediseño.

## Qué construir
1. En escritorio, tres columnas como `social-pc.png`: lista de amigos (añadir por código arriba, «En línea · N» y «Desconectados · N», con avatar, estado y no leídos), conversación con el amigo elegido (mensajes, respuestas rápidas, RETAR) y su ficha (avatar, nivel, estadísticas que ya existan).
2. En móvil, la lista y la conversación son pantallas separadas, como `social.png`.
3. Se conservan todas las acciones actuales: añadir por nick y por código, aceptar y rechazar solicitudes, abrir conversación, retar.
4. Colores de la paleta violeta y lima (GAP-096); de la maqueta, que está en turquesa, solo se copia la composición. Sin botones rojos.
5. Lo que la maqueta muestra y no existe (insignias, cartas favoritas, bloquear/denunciar) no se añade.

## Alcance y camino
Copiar la composición de la imagen con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096). Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (GAP-096):
- **Acciones:** los tests actuales de Amigos y Mensajes siguen en verde.
- **Composición:** test: en escritorio se ven lista, conversación y ficha a la vez; en móvil, una sola.
- **Paleta:** test: ningún botón de Amigos usa `bg-live` ni rojos.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/social-pc.png`, `docs/design/rediseno/social.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de paleta, clasificatoria y rangos (`LATER.md`), funciones que la maqueta muestra y no existen, y cualquier cambio de reglas o cifras.
