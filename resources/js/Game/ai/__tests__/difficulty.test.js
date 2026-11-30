import { describe, expect, it } from 'vitest';
import { applyAction, buildRandomDeck, createMatch, legalActions } from '../../engine/index.js';
import { cards } from '../../engine/__tests__/helpers.js';
import { chooseAction, DIFFICULTIES } from '../index.js';
import games from './fixtures/v01-normal-games.json';

// Las partidas se grabaron (60 semillas, con la IA de 63b41eb) con la IA de v0.1 antes de añadir el parámetro (GAP-023).
const start = (seed) => createMatch({ cards, playerDeck: buildRandomDeck(cards, seed * 2), aiDeck: buildRandomDeck(cards, seed * 2 + 1), seed });

describe('Dificultad de la IA', () => {
    it('CAP12_F01_AC02 normal reproduce partidas grabadas de v0.1', () => {
        expect(games.length).toBeGreaterThanOrEqual(60);
        for (const game of games) {
            let state = start(game.seed);
            for (const recorded of game.actions) {
                expect(chooseAction(state, { difficulty: 'normal' })).toEqual(recorded);
                state = applyAction(state, recorded).state;
            }
            expect(state.over).toEqual(game.over);
        }
    });

    it('CAP12_F01_AC02 sin opciones la IA es la de v0.1 (normal)', () => {
        expect(chooseAction(start(games[0].seed))).toEqual(games[0].actions[0]);
    });

    it('CAP12_F01_AC01 las tres dificultades existen y devuelven una acción legal', () => {
        expect(DIFFICULTIES).toEqual(['easy', 'normal', 'hard']);
        for (const difficulty of DIFFICULTIES) {
            const state = start(games[0].seed);
            expect(legalActions(state)).toContainEqual(chooseAction(state, { difficulty }));
        }
    });

    it('CAP12_F01_AC01 una dificultad desconocida se rechaza', () => {
        expect(() => chooseAction(start(1), { difficulty: 'imposible' })).toThrow();
    });
});
