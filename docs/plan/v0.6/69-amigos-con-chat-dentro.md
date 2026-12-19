---
{"scheduling": {"version": 1, "id": "v0.6/69", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 69, "tier": "L", "dependencies": [], "domains": ["SOC", "PLT"], "paths": ["resources/js/Pages/Friends/", "resources/js/Pages/Messages/", "resources/js/Components/Friends/"], "hotspots": []}}
---
# Unidad v0.6/69: Amigos lleva el chat dentro: conversación en burbujas, respuestas rápidas en chips y ficha del amigo con su perfil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-69-amigos-con-chat-dentro`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- En escritorio la columna central muestra «Abrir chat» en vez de la conversación.
- La ficha del amigo son 4 botones grandes (Retar, Perfil, Chat, Eliminar); el diseño muestra nivel, estadísticas, cartas favoritas, insignias y «Bloquear / denunciar» abajo.
- Añadir amigo tiene dos campos (nick y código); el diseño, un solo buscador «Añadir por código · ST-XXXX».
- En el móvil, las solicitudes van en un panel; el diseño usa una pestaña «SOLICITUDES N».
- Cada amigo de la lista no lleva chat y retar a un toque en su fila.
- El chat del móvil no tiene burbujas: respuestas rápidas en botones grandes, área de texto con contador y «Volver a amigos».

## Qué construir
1. Escritorio: la columna central es la conversación con el amigo elegido, con RETAR en su cabecera; sin paso intermedio.
2. Conversación (escritorio y móvil): burbujas propias a la derecha y del amigo a la izquierda, cartas compartidas como carta compacta, reto como tarjeta con ACEPTAR y AHORA NO; respuestas rápidas como chips sobre un campo de una línea con botón ▶.
3. Ficha del amigo (escritorio): avatar, nivel, estadísticas, cartas favoritas e insignias, con las acciones Perfil y Eliminar abajo.
4. Lista: pestañas AMIGOS | SOLICITUDES N; buscador único que acepta código ST-XXXX o nick; cada fila con avatar, estado, botón de chat (con no leídos) y RETAR o VER.
5. Se conservan todas las acciones: añadir por nick y por código, aceptar y rechazar, retar, compartir carta, eliminar.

## Alcance y camino
Pantallas de Amigos y Mensajes. Las rutas de mensajes se conservan; en escritorio la conversación se carga dentro de Amigos.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Chat dentro:** test: en escritorio, elegir un amigo muestra la conversación en la columna central sin cambiar de página.
- **Burbujas:** test: los mensajes propios y ajenos se alinean a cada lado; un reto muestra ACEPTAR y AHORA NO.
- **Buscador:** test: el mismo campo añade por código y por nick.
- **Acciones:** los tests actuales de Amigos, Mensajes, invitaciones y estado en línea siguen en verde.
- **Paleta:** ningún botón usa rojo.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/social.png`, `docs/design/rediseno/social-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP09, CAP10-F02, CAP18-F01, v0.6/34, 47, 48, 57. «Bloquear / denunciar» no existe y no se añade (LATER.md: moderación).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
L: tamaño grande; carga la conversación dentro de otra pantalla y toca varias funciones sociales.

## Fuera de alcance
Bloquear y denunciar, mensajes en tiempo real nuevos y cambios en las reglas de amistad.
