// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { chooseAction } from '../../ai/index.js';
import { applyAction, createMatch, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { cards, PLAIN_DECK } from '../../engine/__tests__/helpers.js';
import { lunge } from '../effects.js';
import { AI_ATTACK_PAUSE_MS, AI_FIRST_PAUSE_MS, AI_PLAY_PAUSE_MS, aiAttackOf } from '../aiSteps.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: vi.fn(() => Promise.resolve()) }));

// Este test mide el ritmo del turno sin la carta en escena (la cubre rivalPlay.test.js): su duración vale 0 y no se muestra.
vi.mock('../rivalPlay.js', async (importOriginal) => ({ ...(await importOriginal()), sceneMs: () => 0 }));

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

/** Lo que hace cli.js `create` cuando empieza la IA (CAP11-F01-AC16): vista antes de su turno, y un paso por acción suya. */
function createResponse(firstChannel) {
    for (let seed = 1; seed < 200; seed++) {
        let state = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed });
        if (state.firstChannel !== firstChannel) continue;
        const initialEvents = filterEvents(state.initialEvents, 0);
        const initialView = viewFor(state, 0, eventSlugs(initialEvents));
        const steps = [];
        while (!state.over && state.channels[state.cur].ai) {
            const result = applyAction(state, chooseAction(state, { difficulty: 'normal' }));
            state = result.state;
            const events = filterEvents(result.events, 0);
            steps.push({ events, view: viewFor(state, 0, eventSlugs(events)) });
        }

        return {
            seq: 0, events: initialEvents, steps, view: viewFor(state, 0, steps.flatMap((s) => eventSlugs(s.events))),
            ...(steps.length ? { initialView } : {}), legalActions: legalActionsFor(state, 0), over: state.over,
        };
    }
    throw new Error('sin semilla');
}

function mountOpening(initial, { matchId = 77 } = {}) {
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial, send: vi.fn(), root: ref(document.createElement('div')), layer: ref(null), matchId });

            return () => h('div');
        },
    }));

    return { api, wrapper };
}

beforeEach(() => sessionStorage.clear());
afterEach(() => {
    vi.useRealTimers();
    lunge.mockClear();
});

describe('primer turno de la IA animado', () => {
    it('CAP11_F01_AC16 abre con la vista previa y reproduce los steps en orden y con la cadencia de v0.2.1/02', async () => {
        vi.useFakeTimers();
        const initial = createResponse(1);
        expect(initial.steps.length).toBeGreaterThanOrEqual(1);
        const { api, wrapper } = mountOpening(initial);
        await flushPromises();

        expect(api.state.value.cur).toBe(1);
        expect(api.state.value.channels).toEqual(initial.initialView.channels);
        expect(api.ui.busy).toBe(true);

        let previous = initial.initialView.channels;
        let pause = AI_FIRST_PAUSE_MS;
        for (const step of initial.steps) {
            await vi.advanceTimersByTimeAsync(pause - 1);
            expect(api.state.value.channels).toEqual(previous);
            await vi.advanceTimersByTimeAsync(1);
            expect(api.state.value.channels).toEqual(step.view.channels);
            previous = step.view.channels;
            pause = aiAttackOf(step.events) ? AI_ATTACK_PAUSE_MS : AI_PLAY_PAUSE_MS;
        }
        await flushPromises();
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(initial.view.channels);
        expect(api.state.value.cur).toBe(0);
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP11_F01_AC16 no se puede pulsar ninguna acción mientras se reproduce', async () => {
        vi.useFakeTimers();
        const { api, wrapper } = mountOpening(createResponse(1));
        await flushPromises();

        expect(api.myTurn()).toBe(false);
        expect(api.endTurn()).toBeFalsy();
        await vi.advanceTimersByTimeAsync(AI_FIRST_PAUSE_MS - 1);
        expect(api.myTurn()).toBe(false);
        await vi.advanceTimersByTimeAsync(20000);
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP11_F01_AC16 si empieza el jugador no hay reproducción: se abre directo en su estado', async () => {
        vi.useFakeTimers();
        const initial = createResponse(0);
        expect(initial.initialView).toBeUndefined();
        const { api, wrapper } = mountOpening(initial);
        await flushPromises();

        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(initial.view.channels);
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP11_F01_AC16 al recargar tras empezar la reproducción se abre en el estado final sin repetirla', async () => {
        vi.useFakeTimers();
        const initial = createResponse(1);
        const first = mountOpening(initial);
        await flushPromises();
        first.wrapper.unmount(); // recarga a mitad de la reproducción

        const reloaded = mountOpening(initial);
        await flushPromises();
        expect(reloaded.api.ui.busy).toBe(false);
        expect(reloaded.api.state.value.channels).toEqual(initial.view.channels);
        expect(reloaded.api.myTurn()).toBe(true);
        reloaded.wrapper.unmount();
    });

    it('CAP11_F01_AC16 una partida guardada antes de v0.3.1 (steps con view pero sin vista inicial) se abre en el final de golpe', async () => {
        vi.useFakeTimers();
        const initial = createResponse(1);
        const { api, wrapper } = mountOpening({ ...initial, initialView: undefined });
        await flushPromises();

        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(initial.view.channels);
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP11_F01_AC16 con steps sin view (más de 64 KB) y vista inicial se abre en el final de golpe', async () => {
        vi.useFakeTimers();
        const initial = createResponse(1);
        const { api, wrapper } = mountOpening({ ...initial, steps: initial.steps.map((s) => ({ events: s.events })) });
        expect(api.ui.busy).toBe(false); // sin reproducción: ni siquiera arranca
        expect(sessionStorage.getItem('stramers:opening:77')).toBeNull();
        await flushPromises();

        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(initial.view.channels);
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });
});
