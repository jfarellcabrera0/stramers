# ADR-0002: El motor de combate es un módulo JavaScript puro, determinista y que se ejecuta en el cliente

- **Estado:** aceptado (2026-11-29, por la persona responsable del proyecto en la sesión). Resuelve OT-001. ADR-0006 (propuesto), si se acepta, mueve la ejecución del motor al servidor en v0.2; el resto de esta decisión se mantiene.
- **Fecha:** 2026-11-29

## Contexto
El prototipo (`prototipo/index.html`) ya implementa todas las reglas y los efectos de las 52 cartas, junto con la IA y una simulación de equilibrio. Todo está en JavaScript y mezclado con el DOM. En v0.1 solo se juega contra la IA. El modo entre jugadores está en `LATER.md`.

## Decisión
1. **Se extrae el motor del prototipo a `resources/js/Game/engine/`:**
   - es JavaScript sin DOM, sin temporizadores y sin `Math.random`;
   - usa un generador de números aleatorios con semilla;
   - su interfaz está en `docs/tech/arquitectura.md`.
2. **La IA vive en `resources/js/Game/ai/`** y solo usa la interfaz pública del motor.
3. **La animación, el sonido y el chat del directo** consumen los `events` que devuelve el motor.
4. **El servidor solo guarda el historial** (resultado, turnos y semilla). No valida la partida en v0.1.

## Consecuencias
- El port es rápido y conserva el equilibrio que se ha medido.
- El resultado se puede falsificar desde el cliente. Por eso no hay recompensa en monedas mientras no se resuelva OQ-006.
- Guardar la semilla permite repetir partidas más adelante.
- Si el modo entre jugadores llega, el mismo motor puede ejecutarse en Node en el servidor. Si se reescribe en PHP, habrá un ADR nuevo.
