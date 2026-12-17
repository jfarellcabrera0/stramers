import { describe, expect, it } from 'vitest';
import { applyAction, buildRandomDeck, createMatch, legalActions } from '../../engine/index.js';
import { cards, giveTurn, PLAIN_DECK, setBoard, setHand } from '../../engine/__tests__/helpers.js';
import { chooseAction } from '../index.js';

const match = (stage = true) => createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: 1, experiments: { stage } });
const sameAction = (a, b) => JSON.stringify(a) === JSON.stringify(b);

describe('IA y escenarios (CAP19-F04)', () => {
    for (const difficulty of ['normal', 'hard']) {
        it(`CAP19_F04_AC01 la IA (${difficulty}) juega un escenario cuando no hay ninguno y le conviene`, () => {
            const state = match();
            const me = state.cur;
            giveTurn(state, me, 5);
            setBoard(state, me, []);
            setBoard(state, 1 - me, []);
            setHand(state, me, ['colaboracion']);

            expect(chooseAction(state, { difficulty })).toEqual({ type: 'play', handIndex: 0, targets: [] });
        });

        it(`CAP19_F04_AC01 la IA (${difficulty}) echa un escenario del rival que le perjudica cuando tiene uno en mano`, () => {
            const state = match();
            const me = state.cur;
            giveTurn(state, me, 5);
            state.stage = { slug: 'colaboracion', owner: 1 - me };
            setHand(state, me, ['reddit']);

            expect(chooseAction(state, { difficulty })).toEqual({ type: 'play', handIndex: 0, targets: [] });
        });
    }

    it('CAP19_F04_AC01 la IA no cambia su escenario bueno por uno peor', () => {
        const state = match();
        const me = state.cur;
        giveTurn(state, me, 5);
        state.stage = { slug: 'colaboracion', owner: me };
        setHand(state, me, ['reddit']);

        expect(chooseAction(state).type).toBe('endTurn');
    });

    it('CAP19_F04_AC01 con el interruptor apagado la IA ignora la valoración de escenarios', () => {
        const state = match(false);
        const me = state.cur;
        giveTurn(state, me, 5);
        setBoard(state, me, []);
        setHand(state, me, ['colaboracion']);

        // Apagado, la carta es inerte y se juega como cualquier otra por coste (como antes).
        expect(chooseAction(state)).toEqual({ type: 'play', handIndex: 0, targets: [] });
    });

    it('CAP19_F04_AC01 las tres dificultades solo eligen acciones legales en partidas con escenarios', () => {
        for (const difficulty of ['easy', 'normal', 'hard']) {
            for (let seed = 1; seed <= 4; seed++) {
                let state = createMatch({ cards, playerDeck: buildRandomDeck(cards, seed), aiDeck: buildRandomDeck(cards, seed + 9), seed, experiments: { stage: true } });
                let guard = 0;
                while (!state.over && state.turn < 60 && guard++ < 1500) {
                    const action = chooseAction(state, { difficulty });
                    expect(legalActions(state).some((a) => sameAction(a, action))).toBe(true);
                    state = applyAction(state, action).state;
                }
            }
        }
    });
});
