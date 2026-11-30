import { describe, expect, it } from 'vitest';
import { chooseAction } from '../../ai/index.js';
import { applyAction } from '../index.js';
import { newTally, statsOf, track } from '../stats.js';
import { giveTurn, newMatch, setBoard, setHand } from './helpers.js';

/** Juega una partida completa con la IA en los dos canales y devuelve el estado, todos los eventos y los viewers tras cada paso. */
function playOut(seed) {
    let state = newMatch(seed);
    let tally = newTally(state);
    const events = [];
    const deficits = [Math.max(0, state.channels[1].viewers - state.channels[0].viewers)];
    for (let guard = 0; guard < 600 && !state.over; guard++) {
        const result = applyAction(state, chooseAction(state, { difficulty: 'normal' }));
        state = result.state;
        events.push(...result.events);
        tally = track(tally, state, result.events);
        deficits.push(state.channels[1].viewers - state.channels[0].viewers);
    }

    return { state, tally, events, deficits };
}

describe('estadísticas de la partida', () => {
    it('CAP14_F01_AC05 los stats coinciden con los eventos del motor en partidas con semilla fija', () => {
        for (const seed of [1, 2, 3, 4, 5, 6, 7, 8]) {
            const { state, tally, events, deficits } = playOut(seed);
            const stats = statsOf(tally, state);
            const over = events.find((e) => e.type === 'over');

            expect(state.over, `semilla ${seed}`).not.toBeNull();
            expect(stats.illoCombo).toBe(events.some((e) => e.type === 'combo' && e.channel === 0));
            expect(stats.grefgRecord).toBe(over.result === 'win' && over.reason === 'grefg');
            expect(stats.maxDeficitOvercome).toBe(over.result === 'win' ? Math.max(0, ...deficits) : 0);
            expect(stats.cardsPlayed).toEqual(state.channels[0].played);
        }
    });

    it('CAP14_F01_AC05 el combo cuenta solo si lo hace el jugador, no la IA', () => {
        const state = newMatch(1);
        setBoard(state, 0, ['xokas']);
        setBoard(state, 1, ['camera']);
        setHand(state, 1, ['lmd']);
        giveTurn(state, 1, 10);
        const { state: after, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });

        expect(events.some((e) => e.type === 'combo' && e.channel === 1)).toBe(true);
        expect(track(newTally(state), after, events).combo).toBe(false);

        const mine = newMatch(1);
        setBoard(mine, 0, ['camera']);
        setHand(mine, 0, ['lmd']);
        giveTurn(mine, 0, 10);
        const played = applyAction(mine, { type: 'play', handIndex: 0, targets: [] });
        expect(track(newTally(mine), played.state, played.events).combo).toBe(true);
    });

    it('CAP14_F01_AC05 el déficit máximo recuerda el peor momento aunque luego se remonte, y solo vale si se gana', () => {
        const state = newMatch(1);
        state.channels[0].viewers = 8;
        state.channels[1].viewers = 20; // 12 por detrás
        let tally = newTally(state);
        expect(tally.maxDeficit).toBe(12);

        state.channels[0].viewers = 20;
        tally = track(tally, state, []);
        expect(tally.maxDeficit).toBe(12);

        state.over = 'win';
        expect(statsOf(tally, state).maxDeficitOvercome).toBe(12);
        state.over = 'lose';
        expect(statsOf(tally, state).maxDeficitOvercome).toBe(0);
    });

    it('CAP14_F01_AC05 el récord de TheGrefg solo cuenta si gana el jugador', () => {
        const state = newMatch(1);
        const tally = newTally(state);
        expect(statsOf(tally, { ...state, over: 'win', overReason: 'grefg' }).grefgRecord).toBe(true);
        expect(statsOf(tally, { ...state, over: 'lose', overReason: 'grefg' }).grefgRecord).toBe(false);
        expect(statsOf(tally, { ...state, over: 'win', overReason: null }).grefgRecord).toBe(false);
    });

    it('CAP14_F01_AC05 un acumulador ausente (partida anterior) arranca desde el estado actual', () => {
        const state = newMatch(1);
        state.channels[0].viewers = 9;

        expect(track(undefined, state, [])).toEqual({ maxDeficit: 11, combo: false });
    });
});
