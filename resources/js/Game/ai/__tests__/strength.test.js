import { beforeAll, describe, expect, it } from 'vitest';
import { applyAction, buildRandomDeck, createMatch } from '../../engine/index.js';
import { cards } from '../../engine/__tests__/helpers.js';
import { simulateVersus } from '../../sim/simulate.js';
import { chooseAction } from '../index.js';

const GAMES = 2000;
const start = (seed) => createMatch({ cards, playerDeck: buildRandomDeck(cards, seed * 2), aiDeck: buildRandomDeck(cards, seed * 2 + 1), seed });

describe('Fuerza de las dificultades (CAP12-F01-AC03)', () => {
    // Normal contra Normal es el punto de referencia: ambos lados juegan igual.
    let normal;
    let easy;
    let hard;
    beforeAll(() => {
        normal = simulateVersus(cards, { games: GAMES, seed: 1, subject: 'normal', opponent: 'normal' });
        easy = simulateVersus(cards, { games: GAMES, seed: 1, subject: 'easy', opponent: 'normal' });
        hard = simulateVersus(cards, { games: GAMES, seed: 1, subject: 'hard', opponent: 'normal' });
    }, 120000);

    it('CAP12_F01_AC03 fácil gana 10 puntos menos que normal', () => {
        expect(easy.winRate).toBeLessThanOrEqual(normal.winRate - 0.1);
    });

    it('CAP12_F01_AC03 difícil gana 10 puntos más que normal', () => {
        expect(hard.winRate).toBeGreaterThanOrEqual(normal.winRate + 0.1);
    });

    it('CAP12_F01_AC03 ninguna partida se queda sin terminar', () => {
        expect(easy.capped + normal.capped + hard.capped).toBe(0);
    });

    it('CAP12_F01_AC03 las tres dificultades son deterministas con la misma semilla', () => {
        for (const difficulty of ['easy', 'normal', 'hard']) {
            const run = () => {
                let state = start(42);
                const actions = [];
                while (!state.over && actions.length < 400) {
                    const action = chooseAction(state, { difficulty });
                    actions.push(action);
                    state = applyAction(state, action).state;
                }

                return { actions, state };
            };
            expect(run()).toEqual(run());
        }
        expect(simulateVersus(cards, { games: 30, seed: 5, subject: 'easy', opponent: 'hard' }))
            .toEqual(simulateVersus(cards, { games: 30, seed: 5, subject: 'easy', opponent: 'hard' }));
    });

    it('CAP12_F01_AC03 un turno completo de la IA difícil tarda menos de 1 s', () => {
        let state = start(9);
        let worst = 0;
        let turnStart = performance.now();
        let turn = state.turn;
        while (!state.over && state.turn < 40) {
            const action = chooseAction(state, { difficulty: 'hard' });
            state = applyAction(state, action).state;
            if (state.turn !== turn) {
                worst = Math.max(worst, performance.now() - turnStart);
                turnStart = performance.now();
                turn = state.turn;
            }
        }
        expect(worst).toBeLessThan(1000);
    });

    it('CAP12_F01_AC03 las estrategias no usan Math.random durante una partida completa', () => {
        const original = Math.random;
        Math.random = () => {
            throw new Error('Math.random');
        };
        try {
            for (const difficulty of ['easy', 'hard']) {
                let state = start(3);
                for (let i = 0; i < 400 && !state.over; i++) state = applyAction(state, chooseAction(state, { difficulty })).state;
                expect(state.over).toBeTruthy();
            }
        } finally {
            Math.random = original;
        }
    });
});
