---
{"scheduling": {"version": 1, "id": "v0.6/66", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 66, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Components/Match/MatchCard.vue", "resources/css/match.css", "resources/css/match-design.css", "resources/js/Pages/Match/"], "hotspots": []}}
---
# Unidad v0.6/66: Las cartas de la partida usan el diseño nuevo: retrato grande, nombre, efecto y daño y vida, sin fila de categoría

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-66-cartas-de-partida-nuevas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-19, tras la revisión de la app frente al diseño: «las cartas han de pasar al nuevo diseño» (GAP-097).

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- La mano usa `MatchCard.vue` con el aspecto anterior: fila de categoría y rareza («MEME · RARA», «STREAMER · COMÚN»), retrato pequeño y sin texto de efecto.
- v0.6/08 solo le puso el retrato de píxel compacto (GAP-088); el resto de la carta sigue como antes.
- Fuera de la partida, `Card.vue` ya sigue el diseño (v0.4/10, v0.6/26).

## Qué construir
1. La carta de la mano, el inspector y la hoja de carta del móvil se dibujan como la carta nueva de `docs/design/estilo.md` («Cartas»): coste turquesa sobre el retrato, retrato con fondo vivo de la categoría ocupando más de la mitad, nombre con el rombo de rareza, texto del efecto con palabras clave resaltadas, y daño y vida biselados si es creador o lugar.
2. Sin fila de categoría ni de rareza, como en `Card.vue`.
3. Marco por rareza (liso, doble filo con remaches, filo dorado con brillo) y sello INVOCACIÓN, igual que fuera de la partida.
4. En la mano del móvil se usa la versión compacta del diseño (`partida-movil.png`: retrato, nombre, daño y vida); la carta entera se ve en la ficha grande que abre v0.6/64 al tocarla.
5. Se conservan los estados de la partida: jugable (borde lima), no jugable (apagada), seleccionada, y el resaltado por rareza de v0.6/03.

## Alcance y camino
Solo presentación en el cliente. Lo ideal es reutilizar `Card.vue` (o sus piezas) dentro de `MatchCard.vue` en lugar de duplicar estilos. Sin cambios del motor ni del protocolo.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Sin fila de categoría:** test: `MatchCard` no muestra el texto de categoría ni de rareza.
- **Efecto:** test: una carta con efecto muestra su texto en la mano de escritorio y en el inspector, con las palabras clave en `--card-key`.
- **Marco:** test: épica y legendaria llevan su marco y la invocación su sello.
- **Estados:** los tests de jugable, zona de soltado y rareza en partida (v0.6/02, 03, 08) siguen en verde.
- **Contraste:** `contrast.test.js` sigue en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/partida.png`, `docs/design/rediseno/partida-movil.png`, `docs/design/rediseno/sistema-de-carta.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
GAP-097 (nuevo, sustituye el defecto de GAP-088), GAP-086, GAP-096.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Respeta «Texto grande» y «Reducir movimiento»
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: toca un componente compartido por mano, inspector y hoja, sin persistencia ni contrato nuevo.

## Fuera de alcance
La carta de la mesa (`UnitCard.vue`, la cubre v0.6/69), las reglas y los retratos nuevos.
