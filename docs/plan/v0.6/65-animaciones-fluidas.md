---
{"scheduling": {"version": 1, "id": "v0.6/65", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 65, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/effects.js", "resources/js/Game/ui/rarityFx.js", "resources/css/match.css", "resources/css/match-design.css"], "hotspots": []}}
---
# Unidad v0.6/65: Las animaciones de la partida son fluidas: sin pasos, con anticipación y a 60 fps

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-65-animaciones-fluidas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-19, tras v0.6/60: «las animaciones en partida aún son muy toscas, hay que hacerlas mucho más smooth».

## Diagnóstico (estado de `main`)
Quedan 16 animaciones con `steps()` en la partida: el impacto y el hit-stop del ataque (`effects.js`, `steps(4)`), la muerte en píxeles, el brillo de rareza (`rarityFx.js`, `steps(6)`), y en CSS `hit .4s steps(4)`, `shake .4s steps(6)`, el parpadeo de objetivos (`blink steps(1)`), los pulsos de casilla y de mesa (`steps(2)`), la salida de público (`steps(3)`) y el brillo legendario (`steps(4)`).

## Qué construir
1. Todas las animaciones de la partida pasan a curvas continuas (`ease-out`, `ease-in-out` o `cubic-bezier`). Se quita la excepción de «gestos de estilo pixel» de v0.6/60, salvo la muerte en píxeles, que se suaviza con un fundido escalonado por celda en vez de saltos.
2. **Ataque:** anticipación (el atacante retrocede unos px antes de embestir), embestida con `ease-in`, impacto con un pequeño rebote y retorno con `ease-out`; la sacudida de la mesa es amortiguada, no a saltos.
3. **Daño y curación:** el número flota y se desvanece de forma continua; la carta golpeada destella y se recupera sin pasos.
4. **Objetivos y pulsos:** el parpadeo de objetivo pasa a un pulso de brillo suave; los pulsos de casilla y de mesa, a respiración continua.
5. **Rendimiento:** solo se animan `transform` y `opacity` (y `filter` en destellos breves); nada de `width`, `height`, `top` o `left`. Sin caídas visibles en un móvil medio.
6. Con «Reducir movimiento» no se anima nada, como hoy.

## Alcance y camino
Solo presentación e interacción en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor ni de qué juega la IA.

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15):
- **Sin pasos:** test: no queda ningún `steps(` en `Game/ui/*.js` ni en `match*.css`, salvo los que justifique un comentario.
- **Propiedades:** test: los `@keyframes` y `animate()` de la partida solo tocan `transform`, `opacity` y `filter`.
- **Ataque:** test: la embestida tiene tres fases (anticipación, impacto, retorno) con curvas continuas.
- **Reducido:** test: con movimiento reducido no se arranca ninguna animación.
- **Sin regresión:** los tests de `Game/ui` siguen en verde.

## Contratos de implementación
Se conservan `useMatch`, `useAnimations()`, `playSteps` y los eventos del motor.

## Diseño
`docs/design/rediseno/partida.png` y `docs/design/rediseno/partida-movil.png`.

## Primer checkpoint
Lista de lo que cambia, con el estado actual medido o capturado.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Vídeo o GIF a 60 fps de un ataque, una muerte y un meme, antes y después
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas, de la IA o del protocolo, y rediseñar la mesa.
