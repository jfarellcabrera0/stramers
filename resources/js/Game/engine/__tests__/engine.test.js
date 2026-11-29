import { describe, expect, it } from 'vitest';
import { applyAction, applyActionInPlace, buildRandomDeck, cloneState, createMatch, legalActions } from '../index.js';
import { cards, giveTurn, newMatch, PLAIN_DECK, setBoard, setHand } from './helpers.js';

const endTurn = (state) => applyAction(state, { type: 'endTurn' });

/** Elige siempre la primera acción que no sea pasar turno; si no hay, pasa. Es determinista. */
function firstAction(state) {
    const actions = legalActions(state);

    return actions.find((a) => a.type !== 'endTurn') ?? actions[actions.length - 1];
}

function play(seed, steps) {
    let state = createMatch({ cards, playerDeck: buildRandomDeck(cards, seed + 1), aiDeck: buildRandomDeck(cards, seed + 2), seed });
    const log = [...state.initialEvents];
    for (let i = 0; i < steps && !state.over; i++) {
        const result = applyAction(state, firstAction(state));
        state = result.state;
        log.push(...result.events);
    }

    return { state, log };
}

describe('determinismo', () => {
    it.each([1, 42, 2026])('CAP08_F01_AC04 misma semilla y acciones dan el mismo estado (semilla %i, 50 acciones)', (seed) => {
        const a = play(seed, 50);
        const b = play(seed, 50);

        expect(a.state).toEqual(b.state);
        expect(a.log).toEqual(b.log);
        expect(a.log.length).toBeGreaterThan(50);
    });

    it('CAP08_F01_AC04 semillas distintas dan partidas distintas', () => {
        expect(play(1, 50).state).not.toEqual(play(2, 50).state);
    });

    it('CAP08_F01_AC04 aplicar una acción no modifica el estado recibido', () => {
        const state = newMatch(5);
        const snapshot = cloneState(state);

        applyAction(state, { type: 'endTurn' });

        expect(state).toEqual(snapshot);
    });

    it('CAP08_F01_AC04 applyActionInPlace da el mismo resultado que applyAction', () => {
        const state = newMatch(9);
        const viaCopy = applyAction(state, { type: 'endTurn' });
        const inPlace = cloneState(state);
        const events = applyActionInPlace(inPlace, { type: 'endTurn' });

        expect(inPlace).toEqual(viaCopy.state);
        expect(events).toEqual(viaCopy.events);
    });

    it('CAP08_F01_AC04 el estado es serializable (JSON) y se puede retomar', () => {
        const { state } = play(3, 30);
        const restored = { ...JSON.parse(JSON.stringify({ ...state, cards: undefined })), cards: state.cards };

        expect(applyAction(restored, firstAction(restored))).toEqual(applyAction(state, firstAction(state)));
    });
});

describe('reglas', () => {
    it('CAP08_F01_AC04_regla_bits: crecen 1 por turno hasta 10 y se recargan', () => {
        let state = newMatch(1);
        const seen = { 0: [], 1: [] };
        for (let i = 0; i < 26; i++) {
            const ch = state.channels[state.cur];
            seen[ch.index].push(ch.bits);
            state = endTurn(state).state;
        }

        expect(seen[0].slice(0, 12)).toEqual([...Array(12).keys()].map((n) => Math.min(10, n + 1)).slice(0, 12));
        expect(Math.max(...seen[0], ...seen[1])).toBe(10);
        expect(seen[0].slice(-3)).toEqual([10, 10, 10]);
        expect(seen[1].slice(-3)).toEqual([10, 10, 10]);
    });

    it('CAP08_F01_AC04_regla_mesa: 5 en la mesa como máximo', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        setHand(state, state.cur, Array(6).fill('programador')); // coste 0
        let next = state;
        for (let i = 0; i < 5; i++) next = applyAction(next, { type: 'play', handIndex: 0, targets: [] }).state;

        expect(next.channels[state.cur].board).toHaveLength(5);
        expect(legalActions(next).some((a) => a.type === 'play')).toBe(false);
        expect(() => applyAction(next, { type: 'play', handIndex: 0, targets: [] })).toThrow(/ilegal/);
    });

    it('CAP08_F01_AC04_regla_remontada: con 5 o más viewers de diferencia el chat dona 1 bit', () => {
        const state = newMatch(1);
        state.cur = 1;
        state.channels[0].viewers = 15; // 5 por detrás
        state.channels[1].viewers = 20;
        const maxBefore = state.channels[0].maxBits;

        const { state: next, events } = endTurn(state);

        expect(next.channels[0].bits).toBe(maxBefore + 1 + 1);
        expect(events.some((e) => e.type === 'comeback' && e.channel === 0)).toBe(true);
    });

    it('CAP08_F01_AC04_regla_remontada: con 4 de diferencia no hay donación', () => {
        const state = newMatch(1);
        state.cur = 1;
        state.channels[0].viewers = 16;
        state.channels[1].viewers = 20;

        const { state: next, events } = endTurn(state);

        expect(next.channels[0].bits).toBe(state.channels[0].maxBits + 1);
        expect(events.some((e) => e.type === 'comeback')).toBe(false);
    });

    it('CAP08_F01_AC04_regla_fatiga: sin cartas en el mazo, se pierden 1, 2, 3… viewers', () => {
        let state = newMatch(1);
        const ch = state.cur;
        state.channels[ch].deck = [];
        const lost = [];
        for (let i = 0; i < 3; i++) {
            state.cur = 1 - ch; // el turno pasa al canal sin mazo
            const before = state.channels[ch].viewers;
            state = endTurn(state).state;
            lost.push(before - state.channels[ch].viewers);
        }

        expect(lost).toEqual([1, 2, 3]);
    });

    it('CAP08_F01_AC04_regla_twitch: quien empieza segundo recibe un Twitch y una carta más', () => {
        for (const seed of [1, 2, 3, 4, 5, 6]) {
            const state = newMatch(seed);
            const second = state.channels[1 - state.firstChannel];
            const first = state.channels[state.firstChannel];

            expect(second.hand.filter((c) => c.id === 'twitch')).toHaveLength(1);
            expect(second.hand).toHaveLength(5); // 4 cartas y el Twitch
            expect(first.hand).toHaveLength(4); // 3 cartas y la del primer turno
            expect(first.hand.some((c) => c.id === 'twitch')).toBe(false);
        }
    });

    it('CAP08_F01_AC04_regla_twitch: da 3 bits solo ese turno', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur, 1);
        setHand(state, state.cur, ['twitch']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });

        expect(next.channels[state.cur].bits).toBe(1 - 1 + 3);
    });

    it('CAP08_F01_AC04_regla_grefg: si sobrevive 3 de tus turnos, ganas la partida', () => {
        let state = newMatch(1);
        const ch = 0;
        setBoard(state, ch, ['grefg']);
        state.cur = 1;
        const records = [];
        for (let i = 0; i < 3 && !state.over; i++) {
            const result = endTurn(state); // pasa al canal 0
            state = result.state;
            records.push(...result.events.filter((e) => e.type === 'record').map((e) => e.turns));
            if (!state.over) state = endTurn(state).state; // vuelve al canal 1
        }

        expect(records).toEqual([1, 2, 3]);
        expect(state.over).toBe('win');
        expect(state.overReason).toBe('grefg');
    });

    it('CAP08_F01_AC04_regla_grefg: silenciado no cuenta y muere antes de ganar', () => {
        let state = newMatch(1);
        const [grefg] = setBoard(state, 1, ['grefg']);
        grefg.silenced = true;
        state.cur = 0;
        for (let i = 0; i < 4; i++) {
            state = endTurn(state).state;
            state = endTurn(state).state;
        }

        expect(state.over).toBeNull();
    });

    it('CAP08_F01_AC04_regla_illojuan: LMDShow y CameraCafé juntos invocan a IlloJuan 10/10', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        setHand(state, state.cur, ['lmd', 'camera']);

        let next = applyAction(state, { type: 'play', handIndex: 0, targets: [] }).state;
        expect(next.channels[state.cur].board.map((u) => u.id)).toEqual(['lmd']);
        const result = applyAction(next, { type: 'play', handIndex: 0, targets: [] });
        next = result.state;

        const board = next.channels[state.cur].board;
        expect(board.map((u) => u.id)).toEqual(['lmd', 'camera', 'illojuan']);
        expect([board[2].atk, board[2].hp]).toEqual([10, 10]);
        expect(next.combos).toBe(1);
        expect(result.events.some((e) => e.type === 'combo')).toBe(true);
    });

    it('CAP08_F01_AC04_regla_illojuan: una sola mitad no hace combo', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        setHand(state, state.cur, ['lmd']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });

        expect(next.channels[state.cur].board.map((u) => u.id)).toEqual(['lmd']);
        expect(next.combos).toBe(0);
    });

    it('CAP08_F01_AC04_regla_jagger: destruye a todos los demás creadores pero no a las construcciones', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        setBoard(state, state.cur, ['streamer', 'andorra']);
        setBoard(state, 1 - state.cur, ['garmy', 'hottub']);
        setHand(state, state.cur, ['jagger']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });

        expect(next.channels[state.cur].board.map((u) => u.id).sort()).toEqual(['andorra', 'jagger']);
        expect(next.channels[1 - state.cur].board).toHaveLength(0);
    });

    it('CAP08_F01_AC04_regla_polimorf: el creador transformado pasa a ser un Roedor 1/1 en su sitio', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        const rival = 1 - state.cur;
        const [a, b, c] = setBoard(state, rival, ['garmy', 'hottub', 'otaku']);
        setHand(state, state.cur, ['polimorf']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [b.uid] });

        const board = next.channels[rival].board;
        expect(board.map((u) => u.id)).toEqual(['garmy', 'roedor', 'otaku']);
        expect([board[1].atk, board[1].hp]).toEqual([1, 1]);
        expect(board[0].uid).toBe(a.uid);
        expect(board[2].uid).toBe(c.uid);
    });

    it('CAP08_F01_AC04_regla_objetivos: una carta con objetivo exige uno legal', () => {
        const state = newMatch(1);
        giveTurn(state, state.cur);
        const [enemy] = setBoard(state, 1 - state.cur, ['garmy']);
        setHand(state, state.cur, ['suckway']);

        expect(legalActions(state).filter((a) => a.type === 'play')).toEqual([{ type: 'play', handIndex: 0, targets: [enemy.uid] }]);
        expect(() => applyAction(state, { type: 'play', handIndex: 0, targets: [] })).toThrow(/ilegal/);
        expect(() => applyAction(state, { type: 'play', handIndex: 0, targets: [99999] })).toThrow(/ilegal/);
    });

    it('CAP08_F01_AC04_regla_ataque: los creadores recién jugados no atacan y solo se ataca una vez', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [ready, fresh] = setBoard(state, 0, ['garmy', 'garmy']);
        fresh.asleep = true;

        const attackers = new Set(legalActions(state).filter((a) => a.type === 'attack').map((a) => a.attacker));
        expect(attackers).toEqual(new Set([ready.uid]));

        const { state: next } = applyAction(state, { type: 'attack', attacker: ready.uid, target: 'face' });
        expect(next.channels[1].viewers).toBe(20 - ready.atk);
        expect(legalActions(next).some((a) => a.type === 'attack')).toBe(false);
        expect(() => applyAction(next, { type: 'attack', attacker: ready.uid, target: 'face' })).toThrow(/ilegal/);
    });

    it('CAP08_F01_AC04_regla_ataque: dos creadores se hacen daño a la vez', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [mine] = setBoard(state, 0, ['garmy']); // 3/3
        const [theirs] = setBoard(state, 1, ['otaku']); // 1/3

        const { state: next } = applyAction(state, { type: 'attack', attacker: mine.uid, target: theirs.uid });

        expect(next.channels[1].board).toHaveLength(0); // recibe 3 con 3 de vida: cae
        expect(next.channels[0].board[0].hp).toBe(3 - 1); // y recibe 1 de vuelta
        expect(next.channels[1].fallen).toEqual(['otaku']);
    });

    it('CAP08_F01_AC04_regla_fin: ganas si los viewers del rival llegan a 0', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        state.channels[1].viewers = 3;
        const [unit] = setBoard(state, 0, ['garmy']); // 3 de daño

        const { state: next, events } = applyAction(state, { type: 'attack', attacker: unit.uid, target: 'face' });

        expect(next.over).toBe('win');
        expect(events.some((e) => e.type === 'over' && e.result === 'win')).toBe(true);
        expect(legalActions(next)).toEqual([]);
    });

    it('CAP08_F01_AC04_regla_fin: pierdes si tus viewers llegan a 0', () => {
        const state = newMatch(1);
        giveTurn(state, 1);
        state.channels[0].viewers = 3;
        const [unit] = setBoard(state, 1, ['garmy']);

        const { state: next } = applyAction(state, { type: 'attack', attacker: unit.uid, target: 'face' });

        expect(next.over).toBe('lose');
    });

    it('CAP08_F01_AC04_regla_fin: empate si los dos canales llegan a 0 a la vez', () => {
        const state = newMatch(1);
        state.channels[0].viewers = 0;
        state.channels[1].viewers = 0;

        const { state: next } = endTurn(state);

        expect(next.over).toBe('draw');
    });
});

describe('errores', () => {
    it('una acción ilegal lanza un error y no cambia el estado', () => {
        const state = newMatch(1);
        const snapshot = cloneState(state);

        for (const action of [
            { type: 'dance' },
            { type: 'play', handIndex: 99, targets: [] },
            { type: 'attack', attacker: 12345, target: 'face' },
        ]) {
            expect(() => applyAction(state, action)).toThrow(/ilegal/);
        }
        expect(state).toEqual(snapshot);
    });

    it('un mazo con una carta que no está en el catálogo lanza un error', () => {
        expect(() => createMatch({ cards, playerDeck: ['no-existe', ...PLAIN_DECK.slice(1)], aiDeck: PLAIN_DECK, seed: 1 })).toThrow(/catálogo/);
    });

    it('no hay acciones legales cuando la partida ha terminado', () => {
        const state = newMatch(1);
        state.over = 'win';

        expect(legalActions(state)).toEqual([]);
        expect(() => applyAction(state, { type: 'endTurn' })).toThrow(/ilegal/);
    });
});
