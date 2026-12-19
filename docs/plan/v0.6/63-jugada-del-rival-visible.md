---
{"scheduling": {"version": 1, "id": "v0.6/63", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 63, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/", "resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/match.css"], "hotspots": []}}
---
# Unidad v0.6/63: Cada carta que juega el rival se muestra en grande antes de resolverse, con su texto y sus objetivos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-63-jugada-del-rival-visible`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-19: «La IA aún juega muy rápido, cuesta entender qué sucede, posiblemente haya que mostrar de alguna manera las cartas jugadas. Es un problema bastante grave el tema de los hechizos o memes: literalmente cuesta entender qué sucede cuando lo juega el rival».

## Diagnóstico (estado de `main`)
- Un meme (hechizo) del rival solo se ve como su nombre flotando en el centro unos 1,1 s (`visuals.js`, evento `cast`) y una línea en el chat. No se ve la carta ni su texto, ni a quién afecta.
- Un creador del rival aparece en su mesa sin que se vea la carta en grande.
- Pausas actuales del turno del rival (v0.6/61): 1200 / 1400 / 1200 ms y 500 ms marcando el ataque.

## Qué construir
1. **Carta en escena:** cuando el rival (IA o amigo) juega una carta, antes de aplicar su efecto aparece la carta en grande en el centro de la mesa, con su texto completo, durante 1800 ms (2400 ms si es un meme). Un toque o clic la descarta antes.
2. **Objetivos marcados:** mientras la carta está en escena se marcan sus objetivos (creadores o canal) con el contorno de objetivo; al resolverse, una línea o destello va de la carta a cada objetivo antes de que se vean el daño o la curación.
3. **Después:** un creador vuela de la escena a su casilla; un meme se disuelve hacia sus objetivos.
4. **Historial de jugadas:** una tira con las últimas 5 cartas jugadas en la partida (de los dos canales, con color de canal). Pasar el ratón o tocar una abre la carta en grande.
5. **Ritmo:** se mantienen las pausas de v0.6/61; la carta en escena se suma a ellas.
6. Con «Reducir movimiento» la carta en escena se muestra sin animación y se cierra al tocar o tras su tiempo; el clic para saltar (`skip()`) la cierra al momento.

## Alcance y camino
Solo presentación e interacción en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor ni de qué juega la IA.

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15):
- **Escena:** test: un paso del rival con un evento `play` o `cast` muestra la carta en escena con su texto antes de pintar el estado del paso.
- **Duración:** test con temporizadores falsos: 1800 ms para un creador y 2400 ms para un meme; un toque la cierra antes.
- **Objetivos:** test: con un meme de objetivo, el objetivo lleva la marca mientras la carta está en escena.
- **Historial:** test: tras tres jugadas, la tira muestra las tres en orden, la más reciente primero, con su canal.
- **Reducido y saltar:** test de ambos casos.
- **Sin regresión:** los tests de `Game/ui` siguen en verde.

## Contratos de implementación
Se conservan `useMatch`, `useAnimations()`, `playSteps` y los eventos del motor.

## Diseño
`docs/design/rediseno/partida.png` y `docs/design/rediseno/partida-movil.png`.

## Primer checkpoint
Lista de lo que cambia, con el estado actual medido o capturado.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Vídeo o GIF de un turno de la IA con un meme, a 390 y 1280 px
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas, de la IA o del protocolo, y rediseñar la mesa.
