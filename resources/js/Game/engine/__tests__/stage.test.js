import { describe, expect, it } from 'vitest';
import { applyAction, createMatch, legalActions, viewFor } from '../index.js';
import { cards, giveTurn, PLAIN_DECK, setBoard, setHand } from './helpers.js';

const match = (stage, seed = 1) => createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed, experiments: { stage } });
const play = (state, handIndex = 0) => applyAction(state, { type: 'play', handIndex, targets: [] });

describe('escenario compartido (CAP19-F01)', () => {
    it('CAP19_F01_AC01 con el interruptor encendido hay una zona de escenario vacía que ven los dos canales', () => {
        const state = match(true);

        expect(state.stage).toBeNull();
        expect(viewFor(state, 0).stage).toBeNull();
        expect(viewFor(state, 1).stage).toBeNull();
    });

    it('CAP19_F01_AC02 jugar Andorra la pone en el escenario como del jugador, paga 2 y no ocupa la mesa', () => {
        const state = match(true);
        giveTurn(state, state.cur, 5);
        const me = state.cur;
        setHand(state, me, ['andorra']);

        const { state: next, events } = play(state);

        expect(next.stage).toEqual({ slug: 'andorra', owner: me });
        expect(next.channels[me].bits).toBe(3);
        expect(next.channels[me].board).toHaveLength(0);
        expect(events.find((e) => e.type === 'stageSet')).toMatchObject({ card: 'andorra', channel: me, replaced: null });
        for (const channel of [0, 1]) {
            expect(viewFor(next, channel).stage).toEqual({ slug: 'andorra', owner: me });
            expect(viewFor(next, channel).cards.andorra).toBeDefined();
        }
    });

    it('CAP19_F01_AC02 un escenario nuevo echa al anterior, sea de quien sea', () => {
        const state = match(true);
        const me = state.cur;
        state.stage = { slug: 'andorra', owner: 1 - me };
        giveTurn(state, me, 5);
        setHand(state, me, ['andorra']);

        const { state: next, events } = play(state);

        expect(next.stage).toEqual({ slug: 'andorra', owner: me });
        expect(events.find((e) => e.type === 'stageSet').replaced).toBe('andorra');
    });

    it('CAP19_F01_AC03 el escenario no ataca ni es objetivo de nada', () => {
        const state = match(true);
        const me = state.cur;
        giveTurn(state, me, 5);
        setHand(state, me, ['andorra']);
        const { state: next } = play(state);

        expect(legalActions(next).filter((a) => a.type === 'attack')).toHaveLength(0);
        for (const ch of next.channels) expect(ch.board.some((u) => u.id === 'andorra')).toBe(false);
    });

    it('CAP19_F01_AC04 el escenario sigue en juego al pasar turnos hasta que se juega otro', () => {
        let state = match(true);
        const me = state.cur;
        giveTurn(state, me, 5);
        setHand(state, me, ['andorra']);
        state = play(state).state;

        for (let i = 0; i < 4; i++) state = applyAction(state, { type: 'endTurn' }).state;

        expect(state.stage).toEqual({ slug: 'andorra', owner: me });
    });

    it('CAP19_F01_AC02 Andorra en el escenario cura 2 a un aliado herido al empezar el turno de su dueño', () => {
        const state = match(true);
        const me = state.cur;
        state.stage = { slug: 'andorra', owner: me };
        const [hurt] = setBoard(state, me, ['streamer']);
        hurt.hp = 1;
        hurt.maxHp = 5;

        // Pasa el turno del rival y vuelve al del dueño.
        const mid = applyAction(state, { type: 'endTurn' }).state;
        const { state: back, events } = applyAction(mid, { type: 'endTurn' });

        expect(back.channels[me].board[0].hp).toBe(3);
        expect(events.some((e) => e.type === 'heal' && e.amount === 2)).toBe(true);
    });

    it('CAP19_F01_AC06 con el interruptor apagado Andorra va a la mesa y cuesta 3', () => {
        const state = match(false);
        const me = state.cur;
        giveTurn(state, me, 5);
        setHand(state, me, ['andorra']);

        const { state: next, events } = play(state);

        expect(next.stage).toBeNull();
        expect(next.channels[me].board.map((u) => u.id)).toEqual(['andorra']);
        expect(next.channels[me].bits).toBe(2);
        expect(events.some((e) => e.type === 'stageSet')).toBe(false);
    });

    it('CAP19_F01_AC06 sin indicar experimentos el juego es el de v0.3', () => {
        const state = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: 7 });

        expect(state.experiments).toEqual({ stage: false });
        expect(state.cards.andorra.cost).toBe(3);
        expect(state.cards.andorra.isUnit).toBe(true);
    });
});
