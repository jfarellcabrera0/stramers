import { describe, expect, it } from 'vitest';
import { createMatch, filterEvents, forfeitMatch, viewFor } from '../index.js';
import { cards, PLAIN_DECK } from './helpers.js';

const HEX = '0123456789abcdef0123456789abcdef';
const DECK_B = ['streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille', 'raid', 'twitch', 'ibai', 'grefg', 'dross', 'callate', 'piromancia', 'horcus', 'espectador', 'roedor'];
const twoHumans = () => createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed: HEX });

describe('Abandono (CAP18-F02-AC06)', () => {
    it('CAP18_F02_AC06 quien abandona pierde y quien se queda gana, cada uno desde su canal', () => {
        const state = twoHumans();
        const before = JSON.stringify(state);

        const gone0 = forfeitMatch(state, 0);
        expect(viewFor(gone0.state, 0).over).toBe('lose');
        expect(viewFor(gone0.state, 1).over).toBe('win');
        expect(viewFor(gone0.state, 1).overReason).toBe('forfeit');
        expect(forfeitMatch(state, 1).state.over).toBe('win'); // el resultado guardado es el del canal 0
        expect(filterEvents(gone0.events, 1)).toEqual([{ type: 'over', result: 'win', reason: 'forfeit' }]);
        expect(JSON.stringify(state)).toBe(before); // no modifica el original
    });

    it('CAP18_F02_AC06 es idempotente: una partida ya terminada no cambia', () => {
        const done = forfeitMatch(twoHumans(), 0).state;
        const again = forfeitMatch(done, 1);

        expect(again.state).toBe(done);
        expect(again.events).toEqual([]);
        expect(again.state.over).toBe('lose');
    });
});
