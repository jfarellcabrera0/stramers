// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { chooseAction } from '../../ai/index.js';
import { applyAction, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch, setBoard } from '../../engine/__tests__/helpers.js';
import { lunge } from '../effects.js';
import { AI_ANNOUNCE_MS, AI_ATTACK_PAUSE_MS, AI_FIRST_PAUSE_MS, AI_PLAY_PAUSE_MS, aiAttackOf } from '../aiSteps.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: vi.fn(() => Promise.resolve()) }));

// Estos tests miden el ritmo del turno sin la carta en escena (la cubre rivalPlay.test.js): su duración vale 0 y no se muestra.
vi.mock('../rivalPlay.js', async (importOriginal) => ({ ...(await importOriginal()), sceneMs: () => 0 }));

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
    it('CAP11_F01_AC15 reproduce los steps en orden, con las pausas de v0.6/61 (1200 ms, 1400 tras jugar, 1200 tras atacar, 500 de anuncio antes de embestir) y la acción en vuelo bloqueando', async () => {
        vi.useFakeTimers();
        const { api, wrapper, server } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }));
        expect(server.steps.length).toBeGreaterThanOrEqual(3);

        const done = api.endTurn();
        await flushPromises();
        expect(api.ui.busy).toBe(true);
        expect(api.myTurn()).toBe(false);
        expect(api.state.value.cur).toBe(0); // aún no ha empezado la IA

        let previous = api.state.value.channels;
        let pause = AI_FIRST_PAUSE_MS;
        for (const step of server.steps) {
            const announce = aiAttackOf(step.events) ? AI_ANNOUNCE_MS : 0;
            await vi.advanceTimersByTimeAsync(pause + announce - 1);
            expect(api.state.value.channels).toEqual(previous); // sigue la pausa: nada nuevo
            expect(api.ui.busy).toBe(true);
            await vi.advanceTimersByTimeAsync(1);
            expect(api.state.value.channels).toEqual(step.view.channels);
            expect(api.state.value.cur).toBe(step.view.cur);
            previous = step.view.channels;
            pause = aiAttackOf(step.events) ? AI_ATTACK_PAUSE_MS : AI_PLAY_PAUSE_MS;
        }
        await done;
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.cur).toBe(0);
        expect(api.myTurn()).toBe(true);
        const attacks = server.steps.flatMap((s) => s.events).filter((e) => e.type === 'attack' && e.channel === 1);
        expect(lunge).toHaveBeenCalledTimes(attacks.length);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 las pausas son 1200, 1400 y 1200 ms', () => {
        expect([AI_FIRST_PAUSE_MS, AI_PLAY_PAUSE_MS, AI_ATTACK_PAUSE_MS, AI_ANNOUNCE_MS]).toEqual([1200, 1400, 1200, 500]);
    });

    it('CAP11_F01_AC15 el aviso «pensando» (ui.thinking) está visible mientras se reproducen los pasos y se apaga al acabar', async () => {
        vi.useFakeTimers();
        const { api, wrapper, server } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }));
        const index = server.steps.findIndex((step) => aiAttackOf(step.events));
        expect(index).toBeGreaterThanOrEqual(0);
        expect(api.ui.thinking).toBe(false);

        const done = api.endTurn();
        await vi.advanceTimersByTimeAsync(AI_FIRST_PAUSE_MS - 1);
        expect(api.ui.thinking).toBe(true);
        await vi.advanceTimersByTimeAsync(10000);
        await done;
        expect(api.ui.thinking).toBe(false);
        expect(lunge).toHaveBeenCalled();
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 markAttack marca y desmarca atacante y objetivo', async () => {
        const { markAttack } = await vi.importActual('../effects.js');
        const root = document.createElement('div');
        root.innerHTML = '<div data-key="5"></div><div data-key="face0"></div>';
        const clear = markAttack(root, '5', 'face0');
        expect(root.querySelector('[data-key="5"]').classList.contains('ai-attacker')).toBe(true);
        expect(root.querySelector('[data-key="face0"]').classList.contains('ai-target')).toBe(true);
        clear();
        expect(root.querySelectorAll('.ai-attacker, .ai-target').length).toBe(0);
    });

    it('CAP11_F01_AC15 si falla la animación de un paso la pantalla acaba en el estado visible final, sin error', async () => {
        vi.useFakeTimers();
        lunge.mockRejectedValueOnce(new Error('animación'));
        const { api, wrapper, server } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }));
        expect(server.steps.some((step) => aiAttackOf(step.events))).toBe(true);

        const done = api.endTurn();
        await vi.advanceTimersByTimeAsync(10000);
        await done;

        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(server.view.channels);
        expect(api.myTurn()).toBe(true);
        expect(api.chat.value.some((m) => m.text === 'No se ha podido aplicar, inténtalo de nuevo.')).toBe(false);
        wrapper.unmount();
    });

    it('CAP11_F01_AC15 con prefers-reduced-motion los pasos se muestran sin pausas', async () => {
        vi.useFakeTimers(); // sin avanzarlos: con pausas la reproducción no terminaría
        const { api, wrapper, server, restore } = setup((state) => serverResponse(state, 1, { type: 'endTurn' }), { reduced: true });
        api.endTurn();
        await flushPromises();
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.channels).toEqual(server.view.channels);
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
