# ADR-0006: El servidor dirige la partida; el navegador envía cada acción por HTTP y solo ve lo que le toca

- **Estado:** aceptado (2026-11-29, por la persona responsable del proyecto, en sesión). Sustituye a ADR-0005, resuelve OT-006 y OT-008, y modifica ADR-0002 en lo que se indica abajo.
- **Fecha:** 2026-11-29

## Contexto
v0.2 da monedas, experiencia y logros por las partidas (CAP11, CAP13 y CAP14), así que el resultado tiene que ser fiable.

ADR-0005 proponía repetir la partida en el servidor al terminar. Eso impide falsificar el resultado, pero el navegador seguiría recibiendo la semilla y, con ella, conocería la mano de la IA y el orden de los mazos. Además, podría probar jugadas sin conexión antes de enviar la buena. Tampoco serviría de base para las partidas entre jugadores (JcJ, en `LATER.md`), que exigen que el servidor dirija la partida.

La idea original del proyecto (V2 y las ramas de 2025) era que el servidor llevase la partida y el navegador reaccionase.

Opciones que se consideraron:

| | A. Repetir al final (ADR-0005) | B. El servidor dirige; cada acción por HTTP | C. El servidor dirige; por websocket |
|---|---|---|---|
| Resultado no falsificable | Sí | Sí | Sí |
| Información oculta protegida | No | Sí | Sí |
| Base para JcJ | No | Sí, falta el aviso al rival | Sí |
| Infraestructura nueva | Ninguna | Ninguna | Proceso persistente, reconexión y recuperación |
| Retraso por acción | 0 | ~100–200 ms | Mínimo |

Contra la IA no hace falta websocket: el turno de la IA llega en la respuesta a la acción del jugador. Un websocket solo es imprescindible cuando el servidor tiene que avisar de algo que el navegador no ha pedido, como la jugada de otra persona.

## Decisión
**Opción B.** El websocket queda para cuando haya JcJ (`LATER.md`).

1. **Inicio.** «Jugar» llama a `POST /partidas`. Laravel crea la partida (`matches`, estado `started`) con:
   - la semilla, que elige el servidor y **nunca sale del servidor**;
   - el mazo y la dificultad;
   - la instantánea del catálogo (`catalog_snapshot`).

   Después ejecuta el motor para crear el estado inicial y lo guarda en `matches.state`.
2. **Acción.** El navegador envía `POST /partidas/{match}/acciones { seq, action }`. Laravel bloquea la fila de la partida y comprueba que `seq` es el siguiente número esperado. Después ejecuta el motor con el estado guardado, que:
   - aplica la acción si es legal;
   - si la acción pasa el turno, juega el turno completo de la IA;
   - guarda el estado nuevo.
3. **Respuesta de cada acción:** `{ seq, events, view, legalActions, over }`.
   - `view` es el **estado visible** para el jugador: su mano; las dos mesas; los viewers, bits, tamaño de mano y mazo de cada canal; los caídos y el turno.
   - Nunca incluye la semilla, el estado del azar, el orden de los mazos ni las cartas de la mano de la IA.
   - Los `events` se filtran con la misma regla: un robo de la IA no dice qué carta es.
4. **Fin.** Cuando el motor marca la partida como terminada, Laravel guarda el resultado, los turnos y las estadísticas que vienen de los eventos (`stats`). La partida pasa a `finished` (partida válida) y, en la misma transacción, se reparten las recompensas (`Progression`).
5. **Dónde corre el motor** (OT-008). Laravel ejecuta en cada petición `node resources/js/Game/server/cli.js`, que importa el mismo `engine/` y la misma `ai/` que se usan hoy. Recibe por la entrada estándar `{ op: "create" | "act", snapshot, state, action, difficulty }` y devuelve JSON. Se ejecuta con los límites de OT-007.
   - No hay ningún servicio nuevo que desplegar: solo hace falta Node en el servidor, que ya se usa para compilar.
   - El estado de la partida se guarda en la base de datos. Por eso sobrevive a reinicios, y recargar la página retoma la partida.
6. **El navegador pasa a ser un cliente fino.** Pinta `view`, anima los `events` (sin cambiar las animaciones, el sonido ni el chat del directo) y ofrece al jugador solo las `legalActions` que le da el servidor. Ya no ejecuta el motor durante la partida.
7. **Abandono.** Una partida `started` que no termina en las 24 horas siguientes a su inicio pasa a `abandoned` mediante una tarea programada.

## Cambio sobre ADR-0002
- **Se mantiene:** el motor sigue siendo un módulo JavaScript puro, determinista y con semilla; los tests en Vitest siguen igual; y la simulación de equilibrio se sigue ejecutando en local.
- **Cambia:** el motor ya no se ejecuta en el navegador durante la partida, sino en el servidor. El resultado deja de enviarse desde el cliente: `POST /partidas` de v0.1 con `result` se sustituye.

## Consecuencias
- No se puede falsificar el resultado ni ver información oculta. Las recompensas de v0.2 son seguras.
- **Camino a JcJ:**
  - el contrato del navegador (acción → eventos, estado visible y acciones legales) no cambia;
  - habrá que añadir un canal de avisos (Laravel Reverb) para la jugada del rival;
  - el motor tendrá que admitir dos canales humanos;
  - cuando la carga lo pida, puede pasar a un proceso de Node persistente sin cambiar el contrato.
- **Coste:** cada acción tarda lo que tarda arrancar Node más el motor (estimado entre 100 y 200 ms; la unidad v0.2/01 lo mide). Si molesta, la mejora natural es un proceso de Node persistente (OT-008, opción B).
- **Más trabajo en v0.2 que con ADR-0005:**
  - hay que reescribir cómo arranca y avanza la partida en el navegador (`useMatch.js`);
  - el motor necesita una función de estado visible;
  - la partida tiene que guardarse.
- **Sin conexión no se puede jugar.** Contra la IA es aceptable.
