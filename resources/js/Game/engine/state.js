// Estado inicial de la partida y copia del estado.
import { FIRST_HAND, MAX_VIEWERS, SECOND_HAND } from './constants.js';
import { addToHand, draw } from './core.js';
import { buildCardIndex, unprogrammedSlugs } from './mechanics.js';
import { nextFloat, seedWords, shuffled, toSeed } from './rng.js';
import { startTurn } from './rules.js';

function makeChannel(index, ai, deckIds, cards, s) {
    // Se baraja el mazo recibido (CAP08-F01-AC03) y se roba del final, como en el prototipo.
    for (const id of deckIds) {
        if (!cards[id]) throw new Error(`La carta «${id}» del mazo no está en el catálogo.`);
    }
    const order = shuffled(s, deckIds);
    const deck = order.map((id) => ({ cid: ++s.nextUid, id }));

    return {
        index,
        ai,
        viewers: MAX_VIEWERS,
        bits: 0,
        maxBits: 0,
        deck,
        deckIds: order.slice(),
        played: [],
        hand: [],
        board: [],
        fallen: [],
        fatigue: 0,
        healedTurn: -1,
        lowWarned: false,
        attacks: 0,
    };
}

/**
 * Crea una partida: el canal 0 es el del jugador y el canal 1, el de la IA.
 * Devuelve el estado inicial. Los eventos del primer turno están en `state.initialEvents`.
 *
 * @param {{cards: Array, playerDeck: string[], aiDeck: string[], seed: number|string|number[]}} options
 */
export function createMatch({ cards, playerDeck, aiDeck, seed }) {
    const index = buildCardIndex(cards);
    const s = {
        cards: index,
        rng: toSeed(seed),
        seed: seedWords(seed),
        nextUid: 0,
        turn: 0,
        cur: 0,
        firstChannel: 0,
        over: null,
        overReason: null,
        combos: 0,
        channels: [],
        unprogrammed: unprogrammedSlugs(cards),
        initialEvents: [],
    };
    s.channels = [makeChannel(0, false, playerDeck, index, s), makeChannel(1, true, aiDeck, index, s)];

    const c = { s, events: [] };
    const first = nextFloat(s) < 0.5 ? 0 : 1;
    s.cur = first;
    s.firstChannel = first;
    draw(c, s.channels[first], FIRST_HAND);
    draw(c, s.channels[1 - first], SECOND_HAND);
    // Quien empieza segundo recibe un Twitch gratis (equilibrio del prototipo).
    addToHand(c, s.channels[1 - first], 'twitch', 'effect');
    startTurn(c);
    s.initialEvents = c.events;

    return s;
}

/** Copia del estado. El catálogo (`cards`) es inmutable y se comparte sin copiarlo. */
export function cloneState(state) {
    const { cards, ...rest } = state;
    const copy = structuredClone(rest);
    copy.cards = cards;

    return copy;
}
