// Informe de la partida al servidor (historial): se envía una sola vez cuando la partida termina.
// Una partida que el jugador abandona sin terminar no se envía (CAP08-F02-AC02). El resultado no se
// valida en el servidor (ADR-0002), así que no hay recompensas.
import { watch } from 'vue';

const MAX_TURNS = 200;

/**
 * @param {{state: {value: object|null}, deckId: number, send: (payload: object) => Promise<unknown>}} options
 */
export function useMatchReport({ state, deckId, send }) {
    let reported = null; // semilla de la última partida enviada

    watch(
        () => state.value,
        (match) => {
            if (!match?.over || reported === match.seed) return;
            reported = match.seed;
            // Un fallo de red no debe romper la pantalla de fin: la partida ya se ha jugado.
            Promise.resolve(send({ result: match.over, turns: Math.min(match.turn, MAX_TURNS), seed: match.seed, deck_id: deckId })).catch(() => {});
        },
    );
}
