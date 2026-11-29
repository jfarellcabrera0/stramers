# ADR-0005: El servidor valida cada partida repitiéndola con el mismo motor en Node

- **Estado:** sustituido por ADR-0006 (2026-11-29, a petición de la persona responsable, que prefiere que el servidor dirija la partida). Se conserva como registro de la alternativa descartada.
- **Fecha:** 2026-11-29

## Contexto
v0.2 da monedas, experiencia y logros por las partidas (CAP11, CAP13 y CAP14). Con ADR-0002 el resultado lo decide el navegador, así que se podría falsificar. El motor y la IA ya son JavaScript puro y determinista (`resources/js/Game/engine`, `resources/js/Game/ai`): con la misma semilla, los mismos mazos y las mismas acciones del jugador, producen siempre el mismo estado (CAP08-F01-AC04).

## Decisión
1. **Al pulsar «Jugar»,** el servidor crea la partida en estado `started` con:
   - la semilla (la elige el servidor);
   - el mazo;
   - la dificultad;
   - una instantánea del catálogo que se entrega al navegador (las 52 cartas: el mazo de la IA se construye en el motor a partir del catálogo y de la semilla con `buildRandomDeck`), para que una edición de administración en mitad de la partida no la cambie (CAP11-F01-AC06).
2. **El cliente registra solo las acciones del jugador** (`play`, `attack`, `endTurn`). Las de la IA no se envían: se recalculan.
3. **Al terminar, el cliente envía las acciones.** Laravel ejecuta `node resources/js/Game/replay/cli.js` como proceso, con los límites de OT-007, pasándole por la entrada estándar la semilla, los mazos, la dificultad, el catálogo de la instantánea y las acciones.
4. **El script devuelve:**
   - `{ valid: true, result, turns, stats }`, donde `stats` son los datos que necesitan los logros (récord de TheGrefg, combo, mayor desventaja remontada…);
   - o `{ valid: false, reason }`.
5. **El servidor guarda la partida como `valid` o `invalid`** y, solo si es válida, reparte las recompensas en una transacción con `Wallet`, junto con la experiencia y los logros.
6. **Una partida `started` con más de 24 horas** pasa a `abandoned` mediante una tarea programada (`schedule:run`).

## Consecuencias
- El servidor de producción necesita Node 20 o superior (ya hace falta para compilar la interfaz).
- Hay una sola copia del motor: lo que se juega en el navegador es lo que se valida.
- Un jugador puede seguir probando jugadas offline con la misma semilla antes de enviar, pero solo para una partida que el servidor ya le asignó y que caduca. El riesgo es aceptable contra la IA. Para partidas entre jugadores haría falta autoridad real del servidor (`LATER.md`).
- La repetición cuesta CPU, de ahí los límites de OT-007.
- Si Node no está disponible, la partida no se puede validar y queda como no válida con `reason: replay_unavailable`. Así el fallo queda visible y nunca regala recompensas.
