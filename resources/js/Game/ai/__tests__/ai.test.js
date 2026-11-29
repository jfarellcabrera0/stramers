import { describe, expect, it } from 'vitest';
import { applyAction, buildRandomDeck, createMatch, legalActions } from '../../engine/index.js';
import { cards } from '../../engine/__tests__/helpers.js';
import { chooseAction } from '../index.js';

const sameAction = (a, b) => JSON.stringify(a) === JSON.stringify(b);

describe('IA', () => {
    it('CAP08_F01_AC04 la IA solo elige acciones legales en 30 partidas completas', () => {
        let actions = 0;
        for (let seed = 1; seed <= 30; seed++) {
            let state = createMatch({ cards, playerDeck: buildRandomDeck(cards, seed * 2), aiDeck: buildRandomDeck(cards, seed * 2 + 1), seed });
            let guard = 0;
            while (!state.over && state.turn < 80 && guard++ < 2000) {
                const action = chooseAction(state);
                expect(legalActions(state).some((a) => sameAction(a, action))).toBe(true);
                state = applyAction(state, action).state;
                actions++;
            }
            expect(state.over).not.toBeNull();
        }
        expect(actions).toBeGreaterThan(1000);
    });

    it('CAP08_F01_AC04 la IA es determinista: el mismo estado da la misma acción', () => {
        const state = createMatch({ cards, playerDeck: buildRandomDeck(cards, 3), aiDeck: buildRandomDeck(cards, 4), seed: 3 });

        expect(chooseAction(state)).toEqual(chooseAction(state));
    });

    it('la IA pasa turno cuando no puede hacer nada más', () => {
        const state = createMatch({ cards, playerDeck: buildRandomDeck(cards, 3), aiDeck: buildRandomDeck(cards, 4), seed: 3 });
        state.channels[state.cur].hand = [];

        expect(chooseAction(state)).toEqual({ type: 'endTurn' });
    });
});
