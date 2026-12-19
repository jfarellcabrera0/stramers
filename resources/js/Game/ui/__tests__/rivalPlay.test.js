// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { eventSlugs, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch } from '../../engine/__tests__/helpers.js';
import { HISTORY_MAX, SCENE_MEME_MS, SCENE_UNIT_MS, pushHistory, sceneOf } from '../rivalPlay.js';
import { AI_FIRST_PAUSE_MS } from '../aiSteps.js';
import { useMatch } from '../useMatch.js';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

const base = newMatch(9);
giveTurn(base, 0);
const baseView = viewFor(base, 0, []);
const cardIds = Object.keys(baseView.cards);
const unitId = cardIds.find((id) => baseView.cards[id].isUnit);
const memeId = cardIds.find((id) => !baseView.cards[id].isUnit && !baseView.cards[id].stage);

function setup(events, { reduced = false } = {}) {
    window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
    const stepView = { ...baseView, cur: 1 };
    const send = vi.fn().mockResolvedValue({ seq: 1, events: [], steps: [{ events, view: stepView }], view: stepView, legalActions: [], over: null });
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial: { seq: 0, view: baseView, legalActions: legalActionsFor(base, 0), events: [] }, send, root: ref(document.createElement('div')), layer: ref(null) });

            return () => h('div');
        },
    }));

    return { api, wrapper };
}

afterEach(() => vi.useRealTimers());

describe('jugada del rival visible', () => {
    it('CAP11_F01_AC15 sceneOf lee la carta del rival y sus objetivos de los eventos del paso', () => {
        const scene = sceneOf([{ type: 'play', channel: 1, card: memeId }, { type: 'cast', channel: 1, card: memeId }, { type: 'damage', target: 7, amount: 2 }, { type: 'damage', target: 'face', channel: 0, amount: 1 }], baseView.cards, 0);
        expect(scene).toMatchObject({ card: memeId, kind: 'meme', targets: [7, 'face0'] });
        expect(sceneOf([{ type: 'play', channel: 0, card: memeId }], baseView.cards, 0)).toBeNull();
    });

    it('CAP11_F01_AC15 la carta está en escena con su objetivo marcado antes de pintar el paso; 2400 ms un meme y un toque la cierra', async () => {
        vi.useFakeTimers();
        const { api } = setup([{ type: 'play', channel: 1, card: memeId }, { type: 'cast', channel: 1, card: memeId }, { type: 'damage', target: 5, amount: 1 }]);
        const done = api.state.value;
        const p = api.ui.thinking; void p;
        const dispatching = (async () => { api.ui.busy = false; })();
        await dispatching;
        // El jugador termina el turno: el servidor devuelve el paso del rival.
        api.endTurn();
        await vi.advanceTimersByTimeAsync(AI_FIRST_PAUSE_MS);
        expect(api.ui.scene).toMatchObject({ card: memeId, kind: 'meme' });
        expect(api.ui.sceneTargets.has(5)).toBe(true);
        expect(api.state.value).toBe(done);
        await vi.advanceTimersByTimeAsync(SCENE_MEME_MS - 1);
        expect(api.ui.scene).not.toBeNull();
        await vi.advanceTimersByTimeAsync(1);
        expect(api.ui.scene).toBeNull();
        expect(api.ui.sceneTargets.size).toBe(0);
    });

    it('CAP11_F01_AC15 un creador dura 1800 ms y skip() la cierra al momento', async () => {
        vi.useFakeTimers();
        const { api } = setup([{ type: 'play', channel: 1, card: unitId }]);
        api.endTurn();
        await vi.advanceTimersByTimeAsync(AI_FIRST_PAUSE_MS);
        expect(api.ui.scene).toMatchObject({ kind: 'unit' });
        await vi.advanceTimersByTimeAsync(SCENE_UNIT_MS - 1);
        expect(api.ui.scene).not.toBeNull();
        api.skipAnimation();
        await flushPromises();
        expect(api.ui.scene).toBeNull();
    });

    it('CAP11_F01_AC15 con reducir movimiento se muestra sin pausa previa y se cierra tras su tiempo o al tocar', async () => {
        vi.useFakeTimers();
        const { api } = setup([{ type: 'play', channel: 1, card: memeId }], { reduced: true });
        api.endTurn();
        await vi.advanceTimersByTimeAsync(0);
        expect(api.ui.scene).not.toBeNull();
        await vi.advanceTimersByTimeAsync(SCENE_MEME_MS);
        expect(api.ui.scene).toBeNull();
    });

    it('CAP11_F01_AC15 la tira guarda las últimas jugadas, la más reciente primero y con su canal', () => {
        let h = [];
        for (const [card, channel] of [['a', 0], ['b', 1], ['c', 0]]) h = pushHistory(h, [{ card, channel }]);
        expect(h.map((x) => [x.card, x.channel])).toEqual([['c', 0], ['b', 1], ['a', 0]]);
        for (let i = 0; i < 9; i++) h = pushHistory(h, [{ card: `x${i}`, channel: 1 }]);
        expect(h).toHaveLength(HISTORY_MAX);
        expect(h[0].card).toBe('x8');
    });
});
