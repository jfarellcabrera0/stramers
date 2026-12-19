---
{"scheduling": {"version": 1, "id": "v0.6/64", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 64, "tier": "S", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/useTableInput.js", "resources/js/Pages/Match/", "resources/js/Components/Match/"], "hotspots": []}}
---
# Unidad v0.6/64: En el móvil, tocar una carta la abre en grande con JUGAR y CANCELAR

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-64-toque-abre-carta-movil`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** la persona responsable, 2026-12-19: «en teléfono, cuando tocas una carta debería abrirse el menú para jugar la carta o no, pero solo se abre si se deja el dedo, entonces cuesta mucho leer lo que dice la carta».

## Diagnóstico (estado de `main`)
`useTableInput.js`: con dedo, un toque corto sobre una carta de la mano la juega o la selecciona directamente (`onActivate` → `playFromHand`); la carta entera solo se abre con pulsación larga (430 ms) y se cierra al levantar el dedo (`onHoldEnd`), así que no da tiempo a leerla.

## Qué construir
Solo con dedo (`pointerType !== 'mouse'`); con ratón no cambia.
1. Un toque corto sobre una carta de la **mano** abre la ficha grande (la de `ui.peek`) y la deja abierta: carta entera con su texto, y dos botones, **JUGAR** (lima, solo si se puede jugar ahora; si no, apagado con el motivo, por ejemplo «Te faltan 2 bits» o «No es tu turno») y **CANCELAR**.
2. JUGAR hace lo mismo que hoy el toque: juega la carta o pasa a elegir objetivo si lo necesita.
3. Un toque corto sobre una carta de la **mesa** propia en tu turno sigue seleccionándola para atacar; la ficha de una carta de la mesa (propia o rival) se abre con un botón «Ver» en la selección o tocando una carta rival fuera de un ataque.
4. Arrastrar hacia la mesa (o deslizar hacia arriba) sigue jugando la carta sin abrir la ficha.
5. La ficha se cierra con CANCELAR, tocando fuera o con el gesto atrás.

## Alcance y camino
Solo presentación e interacción en el cliente. Sin cambios de reglas del motor, del protocolo con el servidor ni de qué juega la IA.

## Criterios de aceptación
Criterios locales (CAP11-F01-AC15):
- **Toque:** test: un toque corto con dedo en una carta de la mano abre la ficha y no juega la carta.
- **Jugar:** test: JUGAR en la ficha despacha la misma acción que el toque de hoy; con objetivo, pasa a elegirlo.
- **No jugable:** test: sin bits suficientes, JUGAR está apagado y muestra el motivo.
- **Arrastre:** test: arrastrar a la mesa sigue jugando sin ficha.
- **Ratón sin cambios:** test: con ratón el clic se comporta como hoy.
- **Sin regresión:** los tests de `useTableInput` y del tutorial siguen en verde (el tutorial puede pedir JUGAR en vez del toque).

## Contratos de implementación
Se conservan `useMatch`, `useAnimations()`, `playSteps` y los eventos del motor.

## Diseño
`docs/design/rediseno/partida.png` y `docs/design/rediseno/partida-movil.png`.

## Primer checkpoint
Lista de lo que cambia, con el estado actual medido o capturado.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px de la ficha abierta, jugable y no jugable
- [ ] Respeta «Reducir movimiento» y `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de reglas, de la IA o del protocolo, y rediseñar la mesa.
