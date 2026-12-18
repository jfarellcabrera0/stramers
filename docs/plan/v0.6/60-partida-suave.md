---
{"scheduling": {"version": 1, "id": "v0.6/60", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 60, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/", "resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/"], "hotspots": ["resources/js/Game/ui/useMatch.js", "resources/js/Game/ui/effects.js"]}}
---
# Unidad v0.6/60: La partida se mueve con suavidad: respuesta inmediata, cartas que se deslizan y números que cuentan

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-60-partida-suave`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-18: «en la partida todo sucede a trompicones, no es smooth. Hay que suavizar la manera de interactuar aunque eso conlleve que la información tarde más en llegar. Al ser un juego por turnos no importa demasiado».

## Diagnóstico (estado de `main`)
1. Todas las animaciones van a saltos: `useAnimations.js` usa `easing: 'steps(4)'` por defecto y `effects.js` usa `steps(4)`, `steps(6)` y `steps(8)`.
2. `useMatch.apply()` sustituye `state.value` entero en cada respuesta y en cada paso: las cartas aparecen y desaparecen de mano y mesa sin transición, y viewers y bits cambian de golpe. No hay `<Transition>` ni `<TransitionGroup>` en la partida.
3. Al jugar no hay respuesta hasta que contesta el servidor (`dispatch` espera a `sendOnce`): la carta se queda quieta en la mano y luego todo llega a la vez.

## Qué construir
1. **Respuesta inmediata:** al jugar una carta, sale de la mano y vuela a su casilla en cuanto se suelta, antes de la respuesta. Si el servidor la rechaza (error o 409), vuelve a la mano con la misma animación al revés. El estado de verdad sigue siendo el del servidor.
2. **Movimientos continuos (FLIP):** con `captureRects` antes de cada cambio de estado, las cartas que cambian de sitio (mano → mesa, mazo → mano, mesa → descarte) se deslizan desde su posición anterior. Las que entran aparecen con un fundido y una escala corta; las que salen, igual pero al revés.
3. **Curvas suaves:** los deslizamientos, la embestida y las entradas usan `ease-out` o `cubic-bezier` en vez de `steps()`. Se mantienen en pasos los gestos que son de estilo pixel a propósito: la muerte en píxeles y el destello de impacto.
4. **Números que cuentan:** viewers y bits (propios y del rival) cuentan hasta su nuevo valor en unos 400 ms, en vez de saltar.
5. **Un paso cada vez:** los eventos de una respuesta se presentan en orden y cada uno termina antes del siguiente, con una duración mínima por evento. Se acepta que el estado final llegue más tarde. El turno del rival sigue las pausas actuales (`aiSteps.js`).
6. **Movimiento reducido:** con «Reducir movimiento» o `prefers-reduced-motion` todo se presenta al instante, como hoy.
7. **Saltar:** el clic para saltar animaciones (`skip()`) sigue llevando al estado final al momento.

## Alcance y camino
Solo presentación en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor (`seq`, `steps`, `legalActions`) ni de la IA.

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15, CAP11-F01-AC16):
- **Inmediata:** test: al despachar una carta, sale de la mano antes de que resuelva la respuesta; con error vuelve a la mano y el estado es el del servidor.
- **Deslizar:** test: una carta que pasa de la mano a la mesa se anima desde su rectángulo anterior (FLIP), sin `steps()`.
- **Contar:** test: viewers pasa por valores intermedios al cambiar y acaba en el valor del servidor.
- **Orden:** test: con dos eventos en una respuesta, el segundo no empieza hasta que termina el primero.
- **Reducido:** test: con movimiento reducido no hay animaciones y el estado final se pinta al momento.
- **Sin regresión:** los tests de `Game/ui` y de la partida siguen en verde.

## Contratos de implementación
Se conservan `useAnimations()` (`play`, `skip`, `reducedMotion`), `useMatch` y los eventos del motor. Si cambia la curva por defecto de `play`, los gestos de estilo pixel la piden explícita.

## Diseño
`docs/design/rediseno/partida.png` y `docs/design/rediseno/partida-movil.png` (composición, no cambia). El PR adjunta un vídeo o GIF corto a 390 px de jugar una carta, atacar y el turno del rival, antes y después.

## Primer checkpoint
Lista de las animaciones actuales con su curva y duración, y cuáles cambian.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Vídeo o GIF antes y después en el PR
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas, del protocolo o de la IA; sonido; y rediseñar la mesa.
