---
{"scheduling": {"version": 1, "id": "v0.6/62", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 62, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/match.css", "resources/css/match-design.css"], "hotspots": []}}
---
# Unidad v0.6/62: La mesa de PC cabe en pantalla, la vista previa de carta flota encima y FIN DE TURNO va a la derecha

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-62-mesa-pc-a-pantalla`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-18: en PC hay que hacer scroll durante la partida; la vista previa de carta debería ser un hover que resalte por encima de todo, porque ahora la pantalla se ajusta según el tamaño de la carta; y el botón de siguiente turno debería estar en el centro de la pantalla, a la derecha, como en los juegos de este tipo.

## Diagnóstico (estado de `main`, medido en local)
- La partida mide 979 px de alto: sobran 259 px a 1280×720, 211 a 1366×768 y 79 a 1440×900. La mano queda cortada.
- FIN DE TURNO está bajo la mesa propia, a la derecha (y ≈ 860 px): a 768 px de alto no se ve sin bajar.
- La vista previa de carta forma parte de la composición (aviso «Pasa el ratón o toca una carta de la mesa para verla entera» junto a la barra de turno) y desplaza la mesa.

## Qué construir
Solo en escritorio (`lg` y superior); el móvil no cambia.
1. **A pantalla:** la partida ocupa el alto de la ventana (`100dvh`) sin desplazamiento de página desde 1280×720. Mesas, mano y cartas se ajustan al alto disponible: las cartas se reducen si falta sitio y la mano se superpone. El chat se desplaza dentro de su columna.
2. **Vista previa flotante:** al pasar el ratón por una carta de la mano o de la mesa (propia o rival), aparece la carta grande en una capa por encima de todo (`position: fixed`, z alto), junto a la carta y sin salirse de la ventana. No mueve nada de la mesa. Desaparece al retirar el ratón. El aviso de texto se quita en escritorio. En táctil sigue siendo al tocar.
3. **FIN DE TURNO:** a la derecha de la mesa, centrado en vertical entre las dos mesas (a la altura de la barra de turno), siempre visible.

## Alcance y camino
Solo presentación en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor ni de la IA (qué juega).

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15):
- **Sin desplazamiento:** test (o e2e) a 1280×720, 1366×768, 1440×900 y 1920×1080: `scrollHeight` del documento ≤ alto de la ventana y la mano entera visible.
- **Vista previa:** test: al pasar el ratón la vista previa se monta en una capa fija y el rectángulo de la mesa no cambia; queda dentro de la ventana en las cuatro esquinas.
- **Botón:** test: en escritorio FIN DE TURNO está a la derecha y su centro vertical cae entre las dos mesas.
- **Móvil sin cambios:** los tests de v0.6/53 siguen en verde.
- **Sin regresión:** los tests de la partida siguen en verde.

## Contratos de implementación
Se conservan `useMatch`, `useAnimations()` y `playSteps`, y los eventos del motor.

## Diseño
`docs/design/rediseno/partida.png` (composición de escritorio).

## Primer checkpoint
Captura o medida del estado actual junto a la lista de cambios.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 1280×720, 1366×768, 1440×900 y 1920×1080, con la vista previa abierta
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas o de la IA, el móvil y rediseñar la mesa.
