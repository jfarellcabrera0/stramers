// @vitest-environment happy-dom
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h, ref } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import { applyAction, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch } from '../../engine/__tests__/helpers.js';
import { useMatch } from '../useMatch.js';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

/** Respuesta del servidor para un estado (lo que haría cli.js). */
const respond = (state, seq, events = []) => ({ seq, events: filterEvents(events, 0), view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), over: state.over });

function mountMatch(send) {
    const state = newMatch(9);
    giveTurn(state, 0);
    const initial = respond(state, 0);
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial, send, root: ref(null), layer: ref(null) });

            return () => h('div');
        },
    }));

    return { api, wrapper, state };
}

describe('cliente fino de la partida', () => {
    it('CAP11_F01_AC09 pasar turno envía seq+1 al servidor y pinta la respuesta con los eventos de la IA', async () => {
        const next = newMatch(9);
        giveTurn(next, 0);
        const { state: after, events } = applyAction(next, { type: 'endTurn' });
        const send = vi.fn().mockResolvedValue(respond(after, 1, events));
        const { api, wrapper } = mountMatch(send);

        expect(api.myTurn()).toBe(true);
        const initialAiHand = api.state.value.channels[1].handCount;
        await api.endTurn();
        await flushPromises();

        expect(send).toHaveBeenCalledWith(1, { type: 'endTurn' });
        expect(api.state.value.turn).toBe(after.turn);
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels[1].handCount).toBe(after.channels[1].hand.length);
        expect(api.state.value.channels[1].handCount).not.toBe(initialAiHand);
        wrapper.unmount();
    });

    it('CAP11_F01_AC11 en un 409 retoma el estado del servidor y el siguiente envío usa su seq', async () => {
        const server = newMatch(9);
        giveTurn(server, 0, 3);
        const conflict = Object.assign(new Error('409'), { response: { status: 409, data: respond(server, 3) } });
        const send = vi.fn().mockRejectedValueOnce(conflict).mockResolvedValue(respond(server, 4));
        const { api, wrapper } = mountMatch(send);
        expect(api.state.value.channels[0].bits).toBe(10); // estado inicial del navegador

        await api.endTurn();
        await flushPromises();

        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels[0].bits).toBe(3); // el del servidor
        await api.endTurn();
        expect(send).toHaveBeenLastCalledWith(4, { type: 'endTurn' });
        wrapper.unmount();
    });
});
