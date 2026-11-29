// Ayudas de los tests: el catálogo real de la siembra y partidas montadas a mano.
import cards from '../../../../../database/data/cartas.json';
import { summon } from '../core.js';
import { createMatch } from '../state.js';

export { cards };

/** Mazo de 20 cartas comunes sin Twitch ni efectos de azar, para partidas controladas. */
export const PLAIN_DECK = [
    'streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille',
    'streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille',
];

export const newMatch = (seed = 1, playerDeck = PLAIN_DECK, aiDeck = PLAIN_DECK) =>
    createMatch({ cards, playerDeck, aiDeck, seed });

/** Pone `slugs` en la mano del canal (sustituye lo que hubiera). */
export function setHand(state, channel, slugs) {
    state.channels[channel].hand = slugs.map((id) => ({ cid: ++state.nextUid, id }));
}

/** Pone creadores ya despiertos en la mesa del canal. Devuelve las unidades. */
export function setBoard(state, channel, slugs) {
    const c = { s: state, events: [] };
    state.channels[channel].board = [];

    return slugs.map((id) => {
        const unit = summon(c, state.channels[channel], id);
        unit.asleep = false;

        return unit;
    });
}

/** Deja el turno en el canal indicado con los bits al máximo, para jugar cartas sin esperar. */
export function giveTurn(state, channel, bits = 10) {
    state.cur = channel;
    state.channels[channel].bits = bits;
    state.channels[channel].maxBits = Math.max(state.channels[channel].maxBits, bits);
}
