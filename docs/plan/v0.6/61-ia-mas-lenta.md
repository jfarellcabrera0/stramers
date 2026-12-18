---
{"scheduling": {"version": 1, "id": "v0.6/61", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 61, "tier": "S", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/", "resources/js/Pages/Match/", "resources/js/Components/Match/"], "hotspots": []}}
---
# Unidad v0.6/61: La IA juega más despacio: pausas más largas, ataque anunciado y aviso de que está pensando

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-61-ia-mas-lenta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-18, tras jugar con v0.6/60: «me interesaría que la IA jugase más lento».

## Diagnóstico (estado de `main`)
`resources/js/Game/ui/aiSteps.js`: `AI_FIRST_PAUSE_MS = 700`, `AI_PLAY_PAUSE_MS = 800`, `AI_ATTACK_PAUSE_MS = 650`. Las dos IA (contra la IA y el turno del rival amigo, `playRival`) usan `playSteps`.

## Qué construir
1. Pausas nuevas: 1200 ms antes de la primera acción, 1400 ms tras jugar una carta y 1200 ms tras atacar (cifras de la persona responsable el 2026-12-18; sustituyen a las de v0.1 de CAP11-F01-AC15, GAP-035).
2. Antes de cada embestida, unos 500 ms con el atacante y su objetivo marcados (contorno o flecha de la mesa).
3. Mientras se reproducen los pasos del rival, un aviso visible «La IA está pensando…» (o «<nick> está jugando…» contra un amigo) junto a la barra de turno.
4. El clic para saltar (`skip()`) y «Reducir movimiento» llevan al estado final al momento, como hoy.

## Alcance y camino
Solo presentación en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor ni de la IA (qué juega).

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15):
- **Pausas:** test: `playSteps` espera 1200, 1400 y 1200 ms según el paso (temporizadores falsos).
- **Anuncio:** test: antes de la embestida se marca atacante y objetivo durante ~500 ms.
- **Aviso:** test: el aviso está visible mientras se reproducen los pasos y desaparece al acabar.
- **Reducido:** test: con movimiento reducido no hay pausas.
- **Sin regresión:** los tests de `Game/ui` siguen en verde.

## Contratos de implementación
Se conservan `useMatch`, `useAnimations()` y `playSteps`, y los eventos del motor.

## Diseño
`docs/design/rediseno/partida.png` (composición de escritorio).

## Primer checkpoint
Captura o medida del estado actual junto a la lista de cambios.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Vídeo o GIF corto del turno de la IA, antes y después
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas o de la IA, el móvil (salvo las pausas, que son comunes) y rediseñar la mesa.
