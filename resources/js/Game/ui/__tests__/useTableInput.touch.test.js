// @vitest-environment happy-dom
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h, ref } from 'vue';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { applyAction, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch, setHand } from '../../engine/__tests__/helpers.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: () => Promise.resolve() }));

const respond = (state, seq, events = []) => ({ seq, events: filterEvents(events, 0), view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), over: state.over });

const originalMatchMedia = window.matchMedia;
beforeEach(() => {
    window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} }); // móvil: compacto
});
afterEach(() => {
    window.matchMedia = originalMatchMedia;
    vi.useRealTimers();
});

function mountMatch(send) {
    const state = newMatch(9);
    giveTurn(state, 0);
    setHand(state, 0, ['streamer', 'jagger']);
    state.channels[0].bits = 3;
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial: respond(state, 0), send, root: ref(null), layer: ref(null) });

            return () => h('div');
        },
    }));

    return { api, wrapper, state };
}

const under = (dataset) => ({ closest: (selector) => (Object.keys(dataset).some((key) => selector.includes(`[data-${key}]`)) ? { dataset } : null) });
const tap = (api, dataset) => api.onTableClick({ target: under(dataset) });
const fire = (type, init) => window.dispatchEvent(Object.assign(new Event(type), init));

const touchDown = (api, dataset, x = 50, y = 400) => api.onPointerDown({ pointerType: 'touch', clientX: x, clientY: y, target: under(dataset) });
const touchTap = (api, dataset) => {
    touchDown(api, dataset);
    fire('pointerup', {});
    api.onPointerUp();
    api.onTableClick({ target: under(dataset) });
};

describe('v0.6/64 tocar una carta con el dedo la abre en grande', () => {
    it('CAP11_F01_AC15 un toque corto con dedo en la mano abre la ficha y no juega la carta', async () => {
        const send = vi.fn();
        const { api, wrapper } = mountMatch(send);

        touchTap(api, { hand: '0' });
        expect(api.ui.peek).toEqual({ type: 'hand', idx: 0 });
        expect(api.ui.sel).toBeNull();
        await flushPromises();
        expect(send).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 JUGAR en la ficha despacha la misma jugada que antes el toque', async () => {
        const { state } = mountMatch(vi.fn());
        const { state: next, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const send = vi.fn().mockResolvedValue(respond(next, 1, events));
        const { api, wrapper } = mountMatch(send);

        touchTap(api, { hand: '0' });
        api.playPeeked();
        await flushPromises();
        expect(api.ui.peek).toBeNull();
        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [] });
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 una carta sin bits suficientes también abre la ficha y JUGAR no despacha nada', async () => {
        const send = vi.fn();
        const { api, wrapper, state } = mountMatch(send);

        expect(api.canPlayCard(1)).toBe(false);
        touchTap(api, { hand: '1' });
        expect(api.ui.peek).toEqual({ type: 'hand', idx: 1 });
        api.playPeeked();
        await flushPromises();
        expect(send).not.toHaveBeenCalled();
        expect(state.channels[0].bits).toBe(3);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 arrastrar a la mesa sigue jugando sin abrir la ficha', async () => {
        const { state } = mountMatch(vi.fn());
        const { state: next, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const send = vi.fn().mockResolvedValue(respond(next, 1, events));
        const { api, wrapper } = mountMatch(send);
        document.body.innerHTML = '<div data-drop="board" id="z"></div>';
        document.elementFromPoint = () => document.getElementById('z');

        touchDown(api, { hand: '0' });
        api.onPointerMove({ clientX: 50, clientY: 300 });
        api.onPointerUp();
        await flushPromises();
        expect(api.ui.peek).toBeNull();
        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [] });
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 con ratón el clic se comporta como hoy: sube la carta sin abrir la ficha', () => {
        const { api, wrapper } = mountMatch(vi.fn());

        api.onPointerDown({ pointerType: 'mouse', clientX: 50, clientY: 400, target: under({ hand: '0' }) });
        api.onPointerUp();
        api.onTableClick({ target: under({ hand: '0' }) });
        expect(api.ui.peek).toBeNull();
        expect(api.ui.sel).toMatchObject({ type: 'hand', idx: 0 });
        wrapper.unmount();
    });
});
