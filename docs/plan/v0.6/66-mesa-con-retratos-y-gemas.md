---
{"scheduling": {"version": 1, "id": "v0.6/66", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 66, "tier": "L", "dependencies": [{"task": "v0.6/63", "gate": "integration"}, {"task": "v0.6/64", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/match.css", "resources/css/match-design.css"], "hotspots": []}}
---
# Unidad v0.6/66: La mesa sigue el diseño: retrato de cada canal, bits en gemas, pastilla de turno y cartas compactas en la mesa

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-66-mesa-con-retratos-y-gemas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** v0.6/63 (integration), v0.6/64 (start).
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- Cada canal se muestra como una caja «IA» o «Tú» con los viewers en una caja roja grande; el diseño muestra el retrato pixel art del canal con los viewers debajo.
- Los bits son una barra a lo ancho con una sola gema y un chip «BITS 0/0» junto al rival; el diseño muestra una fila de gemas (una por bit máximo, llenas las disponibles) con «BITS 5/8».
- El turno se indica con una barra lima a lo ancho; el diseño usa una pastilla «TU TURNO» (o «ATACANDO») entre las dos filas.
- Las filas vacías de la mesa son dos rectángulos grandes; el diseño muestra cartas compactas (retrato, nombre, daño y vida) en una fila, con un hueco punteado al arrastrar o elegir.

## Qué construir
1. Retrato del canal: avatar pixel art del jugador (el de su perfil o cosmético equipado; la IA, un retrato fijo) con los viewers en una etiqueta pequeña debajo, para los dos canales y en los dos tamaños.
2. Bits en gemas: una gema por bit máximo, llenas las disponibles, con «BITS N/M». En escritorio junto a FIN DE TURNO; en el móvil, en la zona del pulgar como en `partida-movil.png`.
3. Pastilla de turno entre las dos filas: «TU TURNO», «TURNO RIVAL» o «ATACANDO» mientras eliges objetivo, con el rastro punteado del ataque.
4. Cartas de la mesa compactas como en el diseño, del tamaño mínimo de objetivo de CAP23-F03-AC03 en el móvil.
5. FIN DE TURNO se queda donde lo dejó v0.6/62 en escritorio (a la derecha, centrado en vertical), por decisión de la persona responsable del 2026-12-18; en el móvil, abajo a la derecha.

## Alcance y camino
Solo presentación en el cliente. Se conservan `useMatch`, `useAnimations()`, `playSteps` y los eventos del motor.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Retratos:** test: cada canal muestra su retrato y sus viewers; sin cajas «IA»/«Tú».
- **Gemas:** test: con 5 de 8 bits se pintan 8 gemas y 5 llenas, con «BITS 5/8».
- **Turno:** test: la pastilla cambia entre TU TURNO, TURNO RIVAL y ATACANDO.
- **A pantalla:** los tests de v0.6/62 (sin desplazamiento en escritorio) y de v0.6/53 (móvil) siguen en verde.
- **Objetivos:** en el móvil cada carta de la mesa mide al menos 84×116 px (CAP23-F03-AC03).
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/partida.png`, `docs/design/rediseno/partida-movil.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
v0.6/27, 36, 53 y 62 (pasadas anteriores de la mesa), GAP-096.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
L: tamaño grande; toca toda la composición de la mesa en dos tamaños.

## Fuera de alcance
Reglas, IA, el chat (v0.6/64) y la carta de la mano (v0.6/63).
