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
 * Crea una partida con dos canales (0 y 1). `humans` son los canales que maneja una persona; los demás los juega la IA
 * (ADR-0008). Por omisión solo el canal 0 es humano: es la partida contra la IA, compatible con `{ playerDeck, aiDeck }`.
 * Devuelve el estado inicial. Los eventos del primer turno están en `state.initialEvents`.
 *
 * @param {{cards: Array, experiments?: {stage?: boolean}, decks?: string[][], humans?: number[], playerDeck?: string[], aiDeck?: string[], seed: number|string|number[]}} options
 */
export function createMatch({ cards, decks, humans = [0], playerDeck, aiDeck, seed, experiments = {} }) {
    const [deck0, deck1] = decks ?? [playerDeck, aiDeck];
    if (!Array.isArray(deck0) || !Array.isArray(deck1)) throw new Error('Hacen falta los dos mazos: `decks` o `playerDeck` y `aiDeck`.');
    if (!Array.isArray(humans) || humans.some((h) => h !== 0 && h !== 1)) throw new Error('`humans` es una lista de canales (0 y/o 1).');
    // El interruptor se fija aquí y viaja en el estado (CAP19-F01-AC06).
    const flags = { stage: !!experiments.stage };
    const index = buildCardIndex(cards, flags);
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
        experiments: flags,
        stage: null,
    };
    s.channels = [makeChannel(0, !humans.includes(0), deck0, index, s), makeChannel(1, !humans.includes(1), deck1, index, s)];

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
