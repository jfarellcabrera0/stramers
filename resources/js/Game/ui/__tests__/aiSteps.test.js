// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { chooseAction } from '../../ai/index.js';
import { applyAction, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch, setBoard } from '../../engine/__tests__/helpers.js';
import { lunge } from '../effects.js';
import { AI_PAUSE_MS } from '../aiSteps.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: vi.fn(() => Promise.resolve()) }));

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

const view = (state, events = []) => viewFor(state, 0, eventSlugs(events));

/** Lo que haría cli.js: la acción del jugador y un paso por cada acción de la IA. */
function serverResponse(state, seq, action, { withViews = true } = {}) {
    const first = applyAction(state, action);
    let current = first.state;
    const steps = [];
    while (!current.over && current.cur !== 0) {
        const result = applyAction(current, chooseAction(current, { difficulty: 'normal' }));
        current = result.state;
        const events = filterEvents(result.events, 0);
        steps.push(withViews ? { events, view: view(current, events) } : { events });
    }

    return { seq, events: filterEvents(first.events, 0), steps, view: view(current), legalActions: legalActionsFor(current, 0), over: current.over };
}

function setup(response, { reduced = false } = {}) {
    const real = window.matchMedia;
    window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
    const state = newMatch(9);
    giveTurn(state, 0);
    setBoard(state, 1, ['streamer', 'hottub']);
    const server = response(state);
    const send = vi.fn().mockResolvedValue(server);
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial: { seq: 0, view: view(state), legalActions: legalActionsFor(state, 0), events: [] }, send, root: ref(document.createElement('div')), layer: ref(null) });

            return () => h('div');
        },
    }));

    return { api, wrapper, send, server, restore: () => (window.matchMedia = real) };
}

afterEach(() => {
    vi.useRealTimers();
    lunge.mockClear();
});

describe('turno de la IA paso a paso', () => {
    it('CAP11_F01_AC15 reproduce los steps en orden, con una pausa antes de cada acción y la acción en vuelo bloqueando', async () => {
        vi.useFakeTimers();
        const { api, wrapper, server } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }));
        expect(server.steps.length).toBeGreaterThanOrEqual(3);

        const done = api.endTurn();
        await flushPromises();
        expect(api.ui.busy).toBe(true);
        expect(api.myTurn()).toBe(false);
        expect(api.state.value.cur).toBe(0); // aún no ha empezado la IA

        let previous = api.state.value.channels;
        for (const step of server.steps) {
            await vi.advanceTimersByTimeAsync(AI_PAUSE_MS - 1);
            expect(api.state.value.channels).toEqual(previous); // sigue la pausa: nada nuevo
            expect(api.ui.busy).toBe(true);
            await vi.advanceTimersByTimeAsync(1);
            expect(api.state.value.channels).toEqual(step.view.channels);
            expect(api.state.value.cur).toBe(step.view.cur);
            previous = step.view.channels;
        }
        await done;
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.cur).toBe(0);
        expect(api.myTurn()).toBe(true);
        const attacks = server.steps.flatMap((s) => s.events).filter((e) => e.type === 'attack' && e.channel === 1);
        expect(lunge).toHaveBeenCalledTimes(attacks.length);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 la mano de la IA no aparece en ningún estado intermedio que pinta el navegador', async () => {
        vi.useFakeTimers();
        const { api, wrapper, server } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }));
        const done = api.endTurn();
        for (let i = 0; i < server.steps.length; i++) {
            await vi.advanceTimersByTimeAsync(AI_PAUSE_MS);
            expect(api.state.value.channels[1].hand).toBeUndefined();
        }
        await done;
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 con prefers-reduced-motion los pasos se muestran sin pausas', async () => {
        const { api, wrapper, server, restore } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }), { reduced: true });
        await api.endTurn();
        await flushPromises();
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels[0].viewers).toBe(server.view.channels[0].viewers);
        wrapper.unmount();
        restore();
    });

    it('CAP11_F01_AC15 una respuesta sin steps (partida guardada antes) o sin view se presenta de golpe', async () => {
        const old = setup((state) => {
            const r = serverResponse(state, 1, { type: 'endTurn' });

            return { ...r, events: [...r.events, ...r.steps.flatMap((s) => s.events)], steps: undefined };
        });
        await old.api.endTurn();
        await flushPromises();
        expect(old.api.state.value.cur).toBe(0);
        expect(old.api.state.value.channels[0].viewers).toBe(old.server.view.channels[0].viewers);
        old.wrapper.unmount();

        vi.useFakeTimers();
        const trimmed = setup((state) => serverResponse(state, 1, { type: 'endTurn' }, { withViews: false }));
        await trimmed.api.endTurn();
        await flushPromises();
        expect(trimmed.api.ui.busy).toBe(false);
        expect(trimmed.api.state.value.channels[0].viewers).toBe(trimmed.server.view.channels[0].viewers);
        trimmed.wrapper.unmount();
    });
});
