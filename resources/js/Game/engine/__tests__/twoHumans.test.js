import { describe, expect, it } from 'vitest';
import { applyAction, applyActionAs, createMatch, filterEvents, legalActions, legalActionsFor, NotYourTurn, viewFor } from '../index.js';
import { chooseAction } from '../../ai/index.js';
import { cards, PLAIN_DECK, setBoard } from './helpers.js';

const HEX = '0123456789abcdef0123456789abcdef';
const DECK_B = ['streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille', 'raid', 'twitch', 'ibai', 'grefg', 'dross', 'callate', 'piromancia', 'horcus', 'espectador', 'roedor'];
const twoHumans = (seed = HEX) => createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed });

describe('Partida entre dos personas (CAP18-F02)', () => {
    it('CAP18_F02_AC03 accion del canal que no tiene el turno se rechaza', () => {
        const state = twoHumans();
        const waiting = 1 - state.cur;
        const before = JSON.stringify(state);

        expect(() => applyActionAs(state, waiting, { type: 'endTurn' })).toThrow(NotYourTurn);
        try {
            applyActionAs(state, waiting, { type: 'endTurn' });
        } catch (error) {
            expect(error.code).toBe('not_your_turn');
        }
        expect(JSON.stringify(state)).toBe(before);
        expect(legalActionsFor(state, waiting)).toEqual([]);
    });

    it('CAP18_F02_AC03 la acción de quien tiene el turno se aplica y entonces el turno es del otro canal', () => {
        const state = twoHumans();
        const first = state.cur;
        const { state: next } = applyActionAs(state, first, { type: 'endTurn' });

        expect(next.cur).toBe(1 - first);
        expect(() => applyActionAs(next, first, { type: 'endTurn' })).toThrow(NotYourTurn);
        expect(applyActionAs(next, 1 - first, { type: 'endTurn' }).state.cur).toBe(first);
    });

    it('CAP18_F02_AC01 viewFor de cada canal no contiene la mano del otro ni el orden de mazos ni la semilla', () => {
        const state = twoHumans();
        for (const channel of [0, 1]) {
            const other = 1 - channel;
            const view = viewFor(state, channel);
            const json = JSON.stringify(view);

            expect(view.channels[channel].hand.map((c) => c.id)).toEqual(state.channels[channel].hand.map((c) => c.id));
            expect(view.channels[other].hand).toBeUndefined();
            expect(view.channels[other].handCount).toBe(state.channels[other].hand.length);
            expect(view.channels[other].deckCount).toBe(state.channels[other].deck.length);
            for (const key of ['seed', 'rng', 'deck', 'deckIds']) expect(json).not.toContain(`"${key}":`);
            for (const card of state.channels[other].hand) expect(json).not.toContain(`"cid":${card.cid},`);
            for (const word of state.seed) expect(json).not.toContain(String(word));
            // Las definiciones de cartas solo cubren lo visible: una carta que solo tiene el rival en la mano no sale.
            const visible = new Set([...view.channels.flatMap((c) => [...c.board.map((u) => u.id), ...c.fallen]), ...view.channels[channel].hand.map((c) => c.id)]);
            expect(Object.keys(view.cards).sort()).toEqual([...visible].sort());
        }
    });

    it('CAP18_F02_AC01 filterEvents oculta a cada canal las cartas que roba el otro', () => {
        let state = twoHumans();
        const events = [];
        for (let i = 0; i < 4; i++) {
            const result = applyActionAs(state, state.cur, { type: 'endTurn' });
            state = result.state;
            events.push(...result.events);
        }
        for (const channel of [0, 1]) {
            const draws = filterEvents(events, channel).filter((e) => e.type === 'draw');
            expect(draws.some((e) => e.channel !== channel)).toBe(true);
            expect(draws.filter((e) => e.channel !== channel).every((e) => e.card === null)).toBe(true);
            expect(draws.filter((e) => e.channel === channel).every((e) => typeof e.card === 'string')).toBe(true);
        }
    });

    it('CAP18_F02_AC01 el resultado se ve desde cada canal: lo que gana uno lo pierde el otro', () => {
        const state = twoHumans();
        state.over = 'win';
        const events = [{ type: 'over', result: 'win', reason: null }];

        expect(viewFor(state, 0).over).toBe('win');
        expect(viewFor(state, 1).over).toBe('lose');
        expect(filterEvents(events, 0)[0].result).toBe('win');
        expect(filterEvents(events, 1)[0].result).toBe('lose');
    });

    it('CAP18_F02_AC01 el récord de TheGrefg lo gana el canal 1 cuando es suyo (ninguno es IA)', () => {
        const state = twoHumans();
        state.cur = 0;
        const [grefg] = setBoard(state, 1, ['grefg']);
        grefg.grefg = 2;
        state.channels[0].board = [];
        state.channels[0].viewers = 30;

        const { state: next } = applyActionAs(state, 0, { type: 'endTurn' });

        expect(next.over).toBe('lose'); // el resultado es el del canal 0
        expect(viewFor(next, 1).over).toBe('win');
        expect(viewFor(next, 0).over).toBe('lose');
    });

    it('CAP18_F02_AC03 con dos humanos nadie juega por la IA: ningún canal está marcado como IA', () => {
        const state = twoHumans();

        expect(state.channels.map((c) => c.ai)).toEqual([false, false]);
        expect(legalActions(state).length).toBeGreaterThan(0);
    });

    it('CAP12_F01_AC02 compatible hacia atrás: { playerDeck, aiDeck } es lo mismo que decks con humans [0]', () => {
        const old = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: DECK_B, seed: 7 });
        const next = createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0], seed: 7 });

        expect(next).toEqual(old);
        expect(old.channels.map((c) => c.ai)).toEqual([false, true]);
        expect(() => createMatch({ cards, seed: 1 })).toThrow();
        expect(() => createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [2], seed: 1 })).toThrow();
    });

    it('CAP18_F02_AC03 una partida entera entre dos canales humanos solo avanza con la acción de quien tiene el turno', () => {
        let state = twoHumans();
        for (let i = 0; i < 40 && !state.over; i++) {
            const waiting = 1 - state.cur;
            expect(() => applyActionAs(state, waiting, { type: 'endTurn' })).toThrow(NotYourTurn);
            state = applyAction(state, chooseAction(state)).state;
        }
        expect(state.turn).toBeGreaterThan(5);
    });
});
