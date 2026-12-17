import { describe, expect, it } from 'vitest';
import { chooseAction } from '../../ai/index.js';
import { MAX_VIEWERS } from '../constants.js';
import { applyAction } from '../index.js';
import { newTally, statsOf, track } from '../stats.js';
import { PLAIN_DECK, giveTurn, newMatch, setBoard, setHand } from './helpers.js';

// Mazo del jugador con TheGrefg y la combo de IlloJuan, para que las partidas simuladas los produzcan de verdad.
const COMBO_DECK = [...PLAIN_DECK.slice(0, 17), 'grefg', 'lmd', 'camera'];

/** Juega una partida completa con la IA en los dos canales y devuelve el estado, todos los eventos y el acumulador. */
function playOut(seed) {
    let state = newMatch(seed, COMBO_DECK);
    let tally = newTally(state);
    const events = [];
    for (let guard = 0; guard < 600 && !state.over; guard++) {
        const result = applyAction(state, chooseAction(state, { difficulty: 'normal' }));
        state = result.state;
        events.push(...result.events);
        tally = track(tally, state, result.events);
    }

    return { state, tally, events };
}

/** Oráculo independiente: reconstruye los viewers solo con los eventos (daño y curación a los viewers, fatiga) y devuelve el mayor déficit del jugador. */
function deficitFromEvents(events) {
    const viewers = [MAX_VIEWERS, MAX_VIEWERS];
    let max = 0;
    for (const e of events) {
        if (e.type === 'damage' && e.target === 'face') viewers[e.channel] -= e.amount;
        else if (e.type === 'heal' && e.target === 'face') viewers[e.channel] += e.amount;
        else if (e.type === 'fatigue') viewers[e.channel] -= e.amount;
        else continue;
        max = Math.max(max, viewers[1] - viewers[0]);
    }

    return max;
}

const seeds = Array.from({ length: 300 }, (_, i) => i + 1);

describe('estadísticas de la partida', () => {
    it('CAP14_F01_AC05 los stats coinciden con los eventos del motor en partidas con semilla fija', () => {
        const games = seeds.map((seed) => ({ seed, ...playOut(seed) }));
        const seen = { combo: 0, noCombo: 0, record: 0, noRecord: 0, comeback: 0 };

        for (const { seed, state, tally, events } of games) {
            const stats = statsOf(tally, state);
            const over = events.find((e) => e.type === 'over');
            const combo = events.some((e) => e.type === 'combo' && e.channel === 0);
            const record = over.result === 'win' && over.reason === 'grefg';
            const deficit = over.result === 'win' ? deficitFromEvents(events) : 0;

            expect(stats.illoCombo, `combo, semilla ${seed}`).toBe(combo);
            expect(stats.grefgRecord, `récord, semilla ${seed}`).toBe(record);
            expect(stats.maxDeficitOvercome, `déficit, semilla ${seed}`).toBe(deficit);
            expect(stats.cardsPlayed).toEqual(state.channels[0].played);
            seen[combo ? 'combo' : 'noCombo']++;
            seen[record ? 'record' : 'noRecord']++;
            if (deficit >= 10) seen.comeback++;
        }

        // Las semillas elegidas cubren los dos lados de cada estadística: no es verdadero por ser siempre falso.
        expect(seen.combo).toBeGreaterThan(0);
        expect(seen.noCombo).toBeGreaterThan(0);
        expect(seen.record).toBeGreaterThan(0);
        expect(seen.noRecord).toBeGreaterThan(0);
        expect(seen.comeback).toBeGreaterThan(0);
    });

    it('CAP23_F01_AC01 el daño hecho y la carta que más daño recibió salen de los eventos', () => {
        const state = newMatch(1);
        const tally = newTally(state);
        const hit = (channel, source, amount) => ({ type: 'damage', target: 'face', channel, source, amount });
        const after = track(tally, state, [hit(1, 'xokas', 3), hit(0, 'camera', 2), hit(0, 'lmd', 1), hit(0, 'camera', 1), { type: 'damage', target: 'u1', amount: 9, source: 'x' }]);

        expect(after.dealt).toBe(3);
        state.over = 'lose';
        expect(statsOf(after, state)).toMatchObject({ damageDealt: 3, topDamageSource: 'camera' });
        expect(statsOf(newTally(state), state)).toMatchObject({ damageDealt: 0, topDamageSource: null });
        expect(statsOf({ maxDeficit: 0, combo: false }, state)).toMatchObject({ damageDealt: 0, topDamageSource: null }); // acumulador antiguo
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

        expect(track(undefined, state, [])).toMatchObject({ maxDeficit: 11, combo: false });
    });
});
