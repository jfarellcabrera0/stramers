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

describe('la partida en el móvil con una mano', () => {
    it('GAP090_MOV_AC01 tocar una carta jugable la sube y tocar el hueco válido la juega', async () => {
        const { state } = mountMatch(vi.fn());
        const { state: next, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const send = vi.fn().mockResolvedValue(respond(next, 1, events));
        const { api, wrapper } = mountMatch(send);

        tap(api, { hand: '0' });
        expect(send).not.toHaveBeenCalled();
        expect(api.ui.sel).toMatchObject({ type: 'hand', idx: 0 });
        expect(api.canDrop()).toBe(true);
        expect(api.ui.peek).toBeNull();

        tap(api, { drop: '' });
        await flushPromises();
        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [] });
        wrapper.unmount();
    });

    it('GAP090_MOV_AC01 tocar la carta elegida otra vez la baja y tocar fuera, también; sin carta elegida el hueco no juega', async () => {
        const send = vi.fn();
        const { api, wrapper } = mountMatch(send);

        tap(api, { drop: '' });
        expect(send).not.toHaveBeenCalled();
        tap(api, { hand: '0' });
        tap(api, { hand: '0' });
        expect(api.ui.sel).toBeNull();
        expect(api.canDrop()).toBe(false);
        tap(api, { hand: '0' });
        tap(api, {});
        expect(api.ui.sel).toBeNull();
        await flushPromises();
        expect(send).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('GAP090_MOV_AC01 una carta que no se puede jugar se abre entera en vez de subirla', () => {
        const { api, wrapper } = mountMatch(vi.fn());

        tap(api, { hand: '1' });
        expect(api.ui.sel).toBeNull();
        expect(api.ui.peek).toEqual({ type: 'hand', idx: 1 });
        wrapper.unmount();
    });

    it('GAP090_MOV_AC02 al mantener pulsada una carta se ve entera y al soltar se cierra sin jugarla', async () => {
        vi.useFakeTimers();
        const send = vi.fn();
        const { api, wrapper } = mountMatch(send);

        api.onPointerDown({ pointerType: 'touch', clientX: 50, clientY: 400, target: under({ hand: '0' }) });
        vi.advanceTimersByTime(500);
        expect(api.ui.peek).toEqual({ type: 'hand', idx: 0 });

        fire('pointerup', { clientX: 50, clientY: 398 });
        expect(api.ui.peek).toBeNull();
        expect(send).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('GAP090_MOV_AC02 con la carta entera, deslizar hacia arriba la juega', async () => {
        vi.useFakeTimers();
        const { state } = mountMatch(vi.fn());
        const { state: next, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const send = vi.fn().mockResolvedValue(respond(next, 1, events));
        const { api, wrapper } = mountMatch(send);

        api.onPointerDown({ pointerType: 'touch', clientX: 50, clientY: 400, target: under({ hand: '0' }) });
        vi.advanceTimersByTime(500);
        fire('pointermove', { clientX: 52, clientY: 380 });
        expect(send).not.toHaveBeenCalled(); // poco recorrido: aún no
        fire('pointermove', { clientX: 52, clientY: 320 });
        expect(api.ui.peek).toBeNull();
        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [] });
        fire('pointerup', {});
        expect(send).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('GAP090_MOV_AC03 a 390 px FIN DE TURNO mide al menos 160×64 y cada objetivo al menos 84×116 (CSS fuente)', () => {
        const css = readFileSync(resolve(process.cwd(), 'resources/css/match.css'), 'utf8');
        const mobile = css.slice(css.lastIndexOf('/* ===== Móvil con una mano'));

        expect(mobile).toMatch(/#endTurn\s*\{[^}]*min-width:\s*160px[^}]*min-height:\s*64px/);
        expect(mobile).toMatch(/\.board \.card\s*\{[^}]*min-width:\s*84px[^}]*min-height:\s*116px/);
        expect(mobile).toMatch(/@media \(max-width: 600px\)/);
    });
});
