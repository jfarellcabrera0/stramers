// @vitest-environment happy-dom
// v0.6/60: la partida se mueve con suavidad.
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h, nextTick, ref } from 'vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { applyAction, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch, setHand } from '../../engine/__tests__/helpers.js';
import { useAnimations } from '../useAnimations.js';
import { flipCards, playEventsInOrder, EVENT_MIN_MS } from '../effects.js';
import { visualsFor } from '../visuals.js';
import { useCountUp } from '../useCountUp.js';
import { useMatch } from '../useMatch.js';

let reduced = false;
let calls;
beforeEach(() => {
    vi.useFakeTimers();
    reduced = false;
    calls = [];
    window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
    Element.prototype.animate = function animate(frames, opts) {
        calls.push({ el: this, frames, opts, at: Date.now() });

        return { finish() {}, onfinish: null };
    };
});
afterEach(() => {
    useAnimations().skip();
    vi.useRealTimers();
});

const respond = (state, seq, events = []) => ({ seq, events: filterEvents(events, 0), view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), over: state.over });

function mountMatch(send, prepare) {
    const state = newMatch(9);
    giveTurn(state, 0);
    prepare(state);
    const initial = respond(state, 0);
    let api;
    const wrapper = mount(defineComponent({ setup() { api = useMatch({ initial, send, root: ref(null), layer: ref(null) }); return () => h('div'); } }));

    return { api, wrapper, state };
}

describe('la partida se mueve con suavidad (v0.6/60)', () => {
    const prepare = (st) => { setHand(st, 0, ['streamer', 'streamer']); st.channels[0].bits = 3; };

    it('CAP11_F01_AC15 inmediata: la carta sale de la mano antes de la respuesta y con error vuelve', async () => {
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        let fail;
        const send = vi.fn(() => new Promise((_, reject) => { fail = reject; }));
        const { api, wrapper } = mountMatch(send, prepare);
        expect(api.state.value.channels[0].hand).toHaveLength(2);

        api.onTableClick({ target: { closest: (sel) => (sel.includes('[data-hand]') ? { dataset: { hand: '0' } } : null) } });
        await nextTick();
        expect(send).toHaveBeenCalled();
        expect(api.state.value.channels[0].hand).toHaveLength(1); // la respuesta aún no ha llegado

        fail(Object.assign(new Error('x'), { response: { status: 500 } }));
        await flushPromises();
        expect(api.state.value.channels[0].hand).toHaveLength(2);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 inmediata: con éxito el estado es el del servidor', async () => {
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        const { state: next, events } = applyAction(server, { type: 'play', handIndex: 0, targets: [] });
        const { api, wrapper } = mountMatch(vi.fn().mockResolvedValue(respond(next, 1, events)), prepare);
        api.onTableClick({ target: { closest: (sel) => (sel.includes('[data-hand]') ? { dataset: { hand: '0' } } : null) } });
        await flushPromises();
        expect(api.state.value.channels[0].board).toHaveLength(1);
        expect(api.state.value.channels[0].hand).toHaveLength(1);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 deslizar: una carta que cambia de sitio se anima desde su rectángulo anterior sin steps()', () => {
        document.body.innerHTML = '<div id="root"><div data-key="7"></div></div>';
        const root = document.getElementById('root');
        root.querySelector('[data-key="7"]').getBoundingClientRect = () => ({ left: 100, top: 200, width: 50, height: 70 });
        flipCards(root, { 7: { left: 10, top: 20, width: 50, height: 70 } });
        expect(calls).toHaveLength(1);
        expect(calls[0].frames[0].transform).toContain('translate(-90px,-180px)');
        expect(calls[0].opts.easing).not.toMatch(/steps/);
    });

    it('CAP11_F01_AC15 contar: viewers pasa por valores intermedios y acaba en el del servidor', async () => {
        const value = ref(20);
        const seen = [];
        const wrapper = mount(defineComponent({ setup() { const shown = useCountUp(() => value.value); return () => { seen.push(shown.value); return h('span', shown.value); }; } }));
        value.value = 12;
        await nextTick();
        await vi.advanceTimersByTimeAsync(200);
        const mid = wrapper.text();
        expect(Number(mid)).toBeGreaterThan(12);
        expect(Number(mid)).toBeLessThan(20);
        await vi.advanceTimersByTimeAsync(300);
        expect(wrapper.text()).toBe('12');
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 orden: el segundo evento no empieza hasta que termina el primero', async () => {
        document.body.innerHTML = '<div id="root"><div data-key="face0"></div></div><div id="fxLayer"></div>';
        const root = document.getElementById('root');
        const layer = document.getElementById('fxLayer');
        root.querySelector('[data-key="face0"]').getBoundingClientRect = () => ({ left: 0, top: 0, width: 10, height: 10 });
        const events = [{ type: 'damage', target: 'face', channel: 0, amount: 1 }, { type: 'damage', target: 'face', channel: 0, amount: 2 }];
        const done = playEventsInOrder(root, layer, events, {}, 0, {}, { visualsFor });
        await vi.advanceTimersByTimeAsync(0);
        expect(calls).toHaveLength(1);
        await vi.advanceTimersByTimeAsync(EVENT_MIN_MS - 10);
        expect(calls).toHaveLength(1);
        await vi.advanceTimersByTimeAsync(20);
        expect(calls).toHaveLength(2);
        await vi.advanceTimersByTimeAsync(EVENT_MIN_MS);
        await done;
    });

    it('CAP11_F01_AC15 reducido: no hay animaciones y los números se pintan al momento', async () => {
        reduced = true;
        document.body.innerHTML = '<div id="root"><div data-key="7"></div></div><div id="fxLayer"></div>';
        const root = document.getElementById('root');
        root.querySelector('[data-key="7"]').getBoundingClientRect = () => ({ left: 100, top: 200, width: 50, height: 70 });
        flipCards(root, { 7: { left: 10, top: 20, width: 50, height: 70 } });
        const events = [{ type: 'damage', target: 'face', channel: 0, amount: 1 }];
        await playEventsInOrder(root, document.getElementById('fxLayer'), events, {}, 0, {}, { visualsFor });
        expect(calls.filter((c) => c.el.dataset?.key === '7' || c.el.className?.includes?.('float'))).toHaveLength(0);

        const value = ref(20);
        const wrapper = mount(defineComponent({ setup() { const shown = useCountUp(() => value.value); return () => h('span', shown.value); } }));
        value.value = 5;
        await nextTick();
        expect(wrapper.text()).toBe('5');
        wrapper.unmount();
    });
});
