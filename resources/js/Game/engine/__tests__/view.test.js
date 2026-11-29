import { describe, expect, it } from 'vitest';
import { applyAction, filterEvents, legalActionsFor, viewFor } from '../index.js';
import { giveTurn, newMatch, setBoard } from './helpers.js';

describe('estado visible', () => {
    it('CAP11_F01_AC07 viewFor oculta semilla, azar, orden de los mazos y la mano de la IA', () => {
        const state = newMatch(3);
        const view = viewFor(state, 0);
        const json = JSON.stringify(view);

        expect(view.channels[0].hand).toHaveLength(state.channels[0].hand.length);
        expect(view.channels[1].hand).toBeUndefined();
        expect(view.channels[1].handCount).toBe(state.channels[1].hand.length);
        expect(view.channels[1].deckCount).toBe(state.channels[1].deck.length);
        for (const key of ['seed', 'rng', 'deck', 'deckIds']) expect(json).not.toContain(`"${key}":`);
        expect(json).not.toContain('"cid":'.concat(String(state.channels[1].hand[0].cid), ','));
    });

    it('CAP11_F01_AC07 filterEvents oculta la carta que roba la IA y deja la del jugador', () => {
        const events = [
            { type: 'draw', channel: 1, card: 'raid', source: 'deck' },
            { type: 'draw', channel: 0, card: 'twitch', source: 'deck' },
            { type: 'burn', channel: 1, card: 'raid' },
            { type: 'play', channel: 1, card: 'raid', category: 'meme' },
        ];

        const out = filterEvents(events, 0);

        expect(out[0]).toEqual({ type: 'draw', channel: 1, card: null, source: 'deck' });
        expect(out[1].card).toBe('twitch');
        expect(out[2].card).toBeNull();
        expect(out[3].card).toBe('raid');
    });

    it('CAP11_F01_AC07 filterEvents oculta la carta que gana la IA con Millor y deja la del jugador', () => {
        const events = [
            { type: 'effect', channel: 1, card: 'millor', uid: 3, gained: 'grefg' },
            { type: 'effect', channel: 0, card: 'millor', uid: 4, gained: 'raid' },
        ];

        const out = filterEvents(events, 0);

        expect(out[0]).toMatchObject({ card: 'millor', gained: null });
        expect(JSON.stringify(out[0])).not.toContain('grefg');
        expect(out[1].gained).toBe('raid');
    });

    it('CAP11_F01_AC07 los eventos reales de un turno de la IA no filtran sus cartas robadas', () => {
        const state = newMatch(4);
        giveTurn(state, 0);
        const { events } = applyAction(state, { type: 'endTurn' });

        const draws = filterEvents(events, 0).filter((e) => e.type === 'draw' && e.channel === 1);

        expect(draws.length).toBeGreaterThan(0);
        expect(draws.every((e) => e.card === null)).toBe(true);
    });

    it('legalActionsFor solo da acciones al canal que tiene el turno', () => {
        const state = newMatch(5);
        setBoard(state, 0, ['streamer']);
        giveTurn(state, 0);

        expect(legalActionsFor(state, 0)).toContainEqual({ type: 'endTurn' });
        expect(legalActionsFor(state, 1)).toEqual([]);
    });
});
