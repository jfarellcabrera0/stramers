---
{"scheduling": {"version": 1, "id": "v0.6/67", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 67, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/Play.vue", "resources/js/Components/Match/StreamChat.vue", "resources/js/Game/ui/", "resources/css/match.css"], "hotspots": []}}
---
# Unidad v0.6/67: La partida no muestra el chat del directo: ni columna en escritorio ni cinta en el móvil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-67-sin-chat-del-directo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-19: «hay que quitar el chat del directo» (GAP-098).

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- En escritorio, el chat del directo ocupa una columna a la derecha con campo «Escribe en tu chat…» y botón Enviar.
- En el móvil, la última línea del chat va en una cinta en la cabecera, junto a «Salir».
- El chat también lleva los avisos del sistema («Nueva partida. Empiezas tú.») y las donaciones de la remontada («dona 1 bit»).

## Qué construir
1. Se quitan de la partida la columna del chat (`StreamChat`) y la cinta del móvil, en partidas contra la IA, entre amigos y en el tutorial.
2. La mesa usa el ancho liberado en escritorio.
3. La remontada se sigue aplicando igual (regla del motor). Su aviso se ve en la mesa: «+1 bit de remontada» junto a los bits, con su animación y sonido.
4. Los avisos del sistema que hoy solo están en el chat y el jugador necesita (de quién es el turno, fin de partida) ya se ven en la mesa; si alguno solo estaba en el chat, se pasa a la pista del turno.
5. Se borra el código del chat que queda sin uso (componente, estilos y envío de mensajes del jugador al chat); el motor puede seguir generando sus líneas si otra parte las usa.

## Alcance y camino
Cliente de la partida. Si el servidor guarda o valida mensajes del chat del directo enviados por el jugador, se retira esa entrada sin romper partidas guardadas.

## Criterios de aceptación
Criterios locales (GAP-098). CAP18-F02-AC07 y la parte del chat de CAP19-F03-AC02 se retiran en este mismo PR de documentación.
- **Sin chat:** test: la partida (IA, amigos y tutorial) no monta `StreamChat` ni la cinta en 390 y 1280 px.
- **Remontada visible:** test: cuando el motor da el bit de remontada, la mesa muestra «+1 bit de remontada».
- **Sin regresión:** los tests del motor, de la remontada y de la partida siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/partida.png`, `docs/design/rediseno/partida-movil.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
GAP-098 (nuevo), CAP18-F02-AC07 (retirado), CAP19-F03-AC02 (retirada la parte del chat), glosario «Chat del directo» y «Remontada».

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: toca la composición de la partida en los tres modos y quita una entrada del cliente.

## Fuera de alcance
Cambiar la regla de la remontada, los mensajes entre amigos (CAP10-F02) y el rediseño de la mesa (v0.6/69).
