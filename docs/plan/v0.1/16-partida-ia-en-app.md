---
{"scheduling": {"version": 1, "id": "v0.1/16", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 16, "tier": "L", "dependencies": [{"task": "v0.1/03", "gate": "start"}, {"task": "v0.1/02", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/engine/", "resources/js/Game/ai/", "resources/js/Game/ui/", "resources/js/Pages/Match/Play.vue", "app/Http/Controllers/MatchController.php", "package.json", "vitest.config.js", "resources/js/Game/engine/__tests__/", "resources/js/Game/sim/"], "hotspots": ["package.json", "package-lock.json", "routes/web.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/16: El combate del prototipo se juega dentro de la app con un motor determinista

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-16-partida-ia-en-app`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/03](03-catalogo-completo.md) (start), [v0.1/02](02-menu-principal.md) (start).

## Qué construir
Portar el prototipo v0.10 a la app: el motor separado de la interfaz, la IA, la interfaz de partida con la misma sensación (animaciones, sonido, chat del directo y la versión para móvil) y la pantalla de fin. En esta unidad los dos mazos son aleatorios, como en el prototipo, y el catálogo llega como props desde la base de datos (el formato de v0.1/01).

## Alcance y camino
Interfaz y motor en el cliente, y un controlador que solo entrega props. **Es la unidad más grande:** si al hacer el mapa AC → test se estima por encima de 800 líneas, se parte en 16a (motor, IA y simulación, con Vitest) y 16b (pantalla de partida). La división se propone en el informe; no se re-corta en el tracker.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/engine/`: motor puro: estado, reglas, efectos por slug y azar con semilla (planificada)
- `resources/js/Game/ai/`: IA del prototipo sobre la interfaz del motor (planificada)
- `resources/js/Game/ui/`: animaciones, sonido y chat del directo a partir de los events (planificada)
- `resources/js/Pages/Match/Play.vue`: pantalla de partida (planificada)
- `app/Http/Controllers/MatchController.php`: GET /partida con las props cards, deck y seed (planificada)
- `package.json`: Vitest (existente)
- `vitest.config.js`: configuración (planificada)
- `resources/js/Game/engine/__tests__/`: tests del motor (planificada)
- `resources/js/Game/sim/`: simulación (equivalente a window.__stramers.simulate) (planificada)

## Criterios de aceptación
- **CAP08-F01-AC04:** Dadas la misma semilla y la misma secuencia de acciones, entonces el motor de combate produce exactamente el mismo estado final.
- **CAP08-F01-AC06:** Dada una partida terminada (victoria, derrota o empate), entonces se muestran el resultado y los botones «Otra partida» y «Volver al menú».
- **CAP08-F01-AC07:** Dada una pantalla de 600 px de ancho o menos, entonces la partida se juega como en el prototipo v0.10:
  - todo el tablero cabe en la pantalla;
  - al tocar una carta de la mano se abre en grande con el botón «Jugar»;
  - con una pulsación larga sobre una carta de la mesa se abre en grande.

## Contratos de implementación
Interfaz del motor en `docs/tech/arquitectura.md`. Generador de azar con semilla (por ejemplo, mulberry32) dentro del motor. Ni el motor ni la IA usan `Math.random`, `Date` ni el DOM.

Regla de oro del port: **reglas y equilibrio idénticos al prototipo.** Para comprobarlo, la simulación de 2000 partidas debe dar una tasa de victorias de quien empieza en torno al 54 %, con una tolerancia de ±4 puntos.

## Ajustes y glosario
Partida, Canal, IA, Bits, Viewers, Vida, Daño, Mesa, Mano, Remontada, Chat del directo, Motor de combate, Semilla, Invocación.

## Diseño
Idéntico al prototipo v0.10 (`prototipo/index.html`), incluida la versión para móvil.

## Relaciones y prerrequisitos
**ADR-0002 (propuesto)** y **OT-001.** Si no se aceptan, la unidad no empieza. OT-003 (Vitest).

## Primer checkpoint
Falla primero `CAP08_F01_AC04 misma semilla y acciones dan el mismo estado`, porque el motor no existe. El camino mínimo es `createMatch` y `applyAction(endTurn)` con un generador de azar con semilla.

## Definition of Done
- [ ] CAP08_F01_AC04 misma semilla y acciones dan el mismo estado (Vitest, 3 semillas y 50 acciones)
- [ ] Tests de reglas del motor portados: bits hasta 10, 5 en la mesa como máximo, remontada a 5 o más viewers de diferencia, fatiga, Twitch para el segundo, récord de TheGrefg y combo de IlloJuan (uno por regla, nombrados `CAP08_F01_AC04_regla_<x>`)
- [ ] Simulación de 2000 partidas con quien empieza entre el 50 % y el 58 %
- [ ] test_CAP08_F01_AC06_fin_muestra_resultado_otra_partida_y_volver
- [ ] test_CAP08_F01_AC07_movil_tablero_en_pantalla_hoja_y_pulsacion_larga (Playwright a 390×664, como en el prototipo)
- [ ] `npm run build` y `npx vitest run` en la CI
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: tamaño grande y una interfaz pública (motor) con 3 consumidores (pantalla, IA y simulación).

## Fuera de alcance
Usar el mazo propio (v0.1/17), leer las cartas de la base de datos con contrato estricto (v0.1/18), el historial (v0.1/19) y el modo entre jugadores (`LATER.md`).
