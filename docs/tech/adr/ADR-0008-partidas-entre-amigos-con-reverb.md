# ADR-0008: Partidas entre amigos: el servidor dirige y avisa por websocket con Laravel Reverb

- **Estado:** aceptado (2026-11-30, por la persona responsable del proyecto, en sesión).
- **Fecha:** 2026-11-30

## Contexto
ADR-0006 ya hace que el servidor dirija la partida: el navegador envía acciones por HTTP, y el servidor ejecuta el motor y responde con lo que ese jugador puede ver.

Para jugar contra un amigo falta:
- avisar a cada jugador de lo que hace el otro sin que lo pida, que es lo que necesita un websocket;
- que el motor admita dos canales humanos;
- controlar el tiempo de turno y las desconexiones en el servidor.

## Decisión
1. **Avisos por Laravel Reverb**, autoalojado en el mismo k3s (ADR-0007). Usa el protocolo de Pusher, así que cambiar a Pusher u otro servicio es cuestión de configuración.
2. **Canales:**
   - `private-player.{id}`, para las invitaciones y las notificaciones en tiempo real;
   - `presence-match.{id}`, solo para los dos jugadores, para saber si el rival está conectado.
3. **Las acciones siguen yendo por HTTP** (`POST /partidas/{match}/acciones`, el mismo contrato). Cuando una acción se aplica, el servidor responde a quien actúa y emite al rival un evento `MatchAdvanced` con `{ seq, steps }`, filtrados con `viewFor` y `filterEvents` para **el canal del rival**. Cada jugador recibe solo lo que puede ver.
4. **Motor:** `createMatch` acepta qué canales son humanos. La IA solo juega en canales marcados como IA. Una acción solo se acepta del jugador que tiene el turno.
5. **Tiempo de turno:**
   - al empezar cada turno, el servidor programa en la cola un trabajo `TurnTimeout` con un retraso de 75 s, ligado al `seq` actual;
   - si cuando se ejecuta el `seq` no ha cambiado, el servidor aplica `endTurn` en nombre del jugador;
   - la cuenta atrás de los navegadores se calcula a partir de `turnEndsAt`, que envía el servidor.
6. **Desconexión:**
   - cuando un jugador sale del canal de presencia, el servidor programa `ForfeitIfAway` a 2 minutos;
   - si vuelve a tiempo, el trabajo no hace nada; si no, la partida termina con derrota por abandono;
   - volver a la página retoma la partida con el estado visible actual (como CAP11-F01-AC10).
7. **Las partidas entre amigos** (`matches.mode = friend`) se guardan con los dos jugadores y no pasan por `Progression`: no dan monedas, experiencia ni logros.

## Consecuencias
- **La pieza que más cambia en el motor** es crear la partida con dos humanos; el resto (estado visible por canal, pasos, idempotencia) ya existe.
- **Hacen falta en producción** un trabajador de colas y Reverb (ADR-0007). En desarrollo, `php artisan reverb:start` y `queue:work`.
- **Las notificaciones de v0.1** (consulta cada 20 s, OT-002) pueden pasar a tiempo real por `private-player.{id}`. En v0.3 solo las invitaciones lo exigen; el resto sigue consultando para no ampliar el alcance.
- **El emparejamiento público, los espectadores y el ranking** siguen en `LATER.md`.
