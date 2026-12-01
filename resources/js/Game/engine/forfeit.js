import { cloneState } from './state.js';

/**
 * Abandono (CAP18-F02-AC06, GAP-056): el canal `loser` pierde la partida sin más jugadas. El resultado del estado es el del
 * canal 0 (`over`), igual que al terminar por viewers; `overReason: 'forfeit'` lo distingue. No modifica el estado recibido.
 * Si la partida ya ha terminado devuelve el mismo estado sin eventos.
 */
export function forfeitMatch(state, loser) {
    if (state.over) return { state, events: [] };
    const next = cloneState(state);
    next.over = loser === 0 ? 'lose' : 'win';
    next.overReason = 'forfeit';

    return { state: next, events: [{ type: 'over', result: next.over, reason: 'forfeit' }] };
}
