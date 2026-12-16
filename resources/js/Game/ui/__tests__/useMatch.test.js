// @vitest-environment happy-dom
import { mount, flushPromises } from '@vue/test-utils';
import { defineComponent, h, ref } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import { applyAction, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch, setBoard, setHand } from '../../engine/__tests__/helpers.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: () => Promise.resolve() }));

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

/** Respuesta del servidor para un estado (lo que haría cli.js). */
const respond = (state, seq, events = []) => ({ seq, events: filterEvents(events, 0), view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), over: state.over });

function mountMatch(send, prepare = () => {}, extra = {}) {
    const state = newMatch(9);
    giveTurn(state, 0);
    prepare(state);
    const initial = { ...respond(state, 0), ...extra };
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
    it('CAP14_F01_AC05 achievements sale de la partida recargada y de la respuesta del fin', async () => {
        const achievements = [{ slug: 'victoria_dificil', name: 'Duro de roer', icon: 'x', reward: 250 }];
        const next = newMatch(9);
        giveTurn(next, 0);
        const { state: after, events } = applyAction(next, { type: 'endTurn' });
        const send = vi.fn().mockResolvedValue({ ...respond(after, 1, events), achievements });
        const { api, wrapper } = mountMatch(send);
        expect(api.achievements.value).toEqual([]);

        await api.endTurn();
        await flushPromises();
        expect(api.achievements.value).toEqual(achievements);
        wrapper.unmount();

        const reloaded = mountMatch(vi.fn(), () => {}, { achievements });
        expect(reloaded.api.achievements.value).toEqual(achievements);
        reloaded.wrapper.unmount();
    });

    it('CAP13_F01_AC03 levelUp sale de la partida recargada y de la respuesta del fin', async () => {
        const levelUp = { from: 1, level: 2, levels: [2], coins: 200 };
        const next = newMatch(9);
        giveTurn(next, 0);
        const { state: after, events } = applyAction(next, { type: 'endTurn' });
        const send = vi.fn().mockResolvedValue({ ...respond(after, 1, events), levelUp });
        const { api, wrapper } = mountMatch(send);
        expect(api.levelUp.value).toBeNull();

        await api.endTurn();
        await flushPromises();
        expect(api.levelUp.value).toEqual(levelUp);
        wrapper.unmount();

        const reloaded = mountMatch(vi.fn(), () => {}, { levelUp });
        expect(reloaded.api.levelUp.value).toEqual(levelUp);
        reloaded.wrapper.unmount();
    });

    it('CAP13_F01_AC01 xp sale de la partida recargada y de la respuesta del fin', async () => {
        const next = newMatch(9);
        giveTurn(next, 0);
        const { state: after, events } = applyAction(next, { type: 'endTurn' });
        const send = vi.fn().mockResolvedValue({ ...respond(after, 1, events), xp: 45 });
        const { api, wrapper } = mountMatch(send);
        expect(api.xp.value).toBeNull();

        await api.endTurn();
        await flushPromises();
        expect(api.xp.value).toBe(45);
        wrapper.unmount();

        const reloaded = mountMatch(vi.fn(), () => {}, { xp: 22 });
        expect(reloaded.api.xp.value).toBe(22);
        reloaded.wrapper.unmount();
    });

    it('CAP11_F02_AC01 reward sale de la partida recargada y de la respuesta del fin', async () => {
        const next = newMatch(9);
        giveTurn(next, 0);
        const { state: after, events } = applyAction(next, { type: 'endTurn' });
        const reward = { coins: 100, dailyCapReached: false };
        const send = vi.fn().mockResolvedValue({ ...respond(after, 1, events), reward });
        const { api, wrapper } = mountMatch(send);
        expect(api.reward.value).toBeNull();

        await api.endTurn();
        await flushPromises();
        expect(api.reward.value).toEqual(reward);
        wrapper.unmount();

        const reloaded = mountMatch(vi.fn(), () => {}, { reward: { coins: 0, dailyCapReached: true } });
        expect(reloaded.api.reward.value).toEqual({ coins: 0, dailyCapReached: true });
        reloaded.wrapper.unmount();
    });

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

    it('CAP11_F01_AC09 en un 409 retoma el estado del servidor y el siguiente envío usa su seq', async () => {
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

    /** Un toque sobre la mesa: `dataset` dice qué hay bajo el dedo (hand, unit o face). */
    const tap = (api, dataset) => api.onTableClick({
        target: { closest: (selector) => (Object.keys(dataset).some((key) => selector.includes(`[data-${key}]`)) ? { dataset } : null) },
    });
    const afterAction = (state, seq, action) => {
        const { state: next, events } = applyAction(state, action);

        return respond(next, seq, events);
    };

    it('CAP11_F01_AC08 jugar una carta sin objetivo envía la acción play de legalActions', async () => {
        const prepare = (st) => {
            setHand(st, 0, ['streamer', 'jagger']);
            st.channels[0].bits = 3;
        };
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        const send = vi.fn().mockResolvedValue(afterAction(server, 1, { type: 'play', handIndex: 0, targets: [] }));
        const { api, wrapper } = mountMatch(send, prepare);

        expect(api.canPlayCard(0)).toBe(true);
        expect(api.canPlayCard(1)).toBe(false); // Jagger cuesta 10 y el servidor no lo ofrece como legal
        tap(api, { hand: '1' });
        expect(send).not.toHaveBeenCalled();
        tap(api, { hand: '0' });
        await flushPromises();

        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [] });
        expect(api.state.value.channels[0].board.map((u) => u.id)).toEqual(['streamer']);
        wrapper.unmount();
    });

    it('CAP11_F01_AC08 una carta con objetivo pide elegirlo y solo ofrece los de legalActions', async () => {
        let enemy;
        const prepare = (st) => {
            setHand(st, 0, ['lag']);
            [enemy] = setBoard(st, 1, ['streamer']);
        };
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        const send = vi.fn().mockResolvedValue(afterAction(server, 1, { type: 'play', handIndex: 0, targets: [enemy.uid] }));
        const { api, wrapper } = mountMatch(send, prepare);

        tap(api, { hand: '0' });
        expect(send).not.toHaveBeenCalled();
        expect(api.ui.sel).toMatchObject({ type: 'hand', idx: 0 });
        expect([...api.validTargets()]).toEqual([enemy.uid]);
        tap(api, { unit: String(enemy.uid) });
        await flushPromises();

        expect(send).toHaveBeenCalledWith(1, { type: 'play', handIndex: 0, targets: [enemy.uid] });
        wrapper.unmount();
    });

    it('CAP11_F01_AC08 atacar: elige un creador listo y su objetivo y envía la acción attack', async () => {
        let mine;
        const prepare = (st) => {
            setHand(st, 0, []);
            [mine] = setBoard(st, 0, ['garmy']);
            setBoard(st, 1, []);
        };
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        const send = vi.fn().mockResolvedValue(afterAction(server, 1, { type: 'attack', attacker: mine.uid, target: 'face' }));
        const { api, wrapper } = mountMatch(send, prepare);

        expect(api.canAttackUnit(api.state.value.channels[0].board[0])).toBe(true);
        tap(api, { unit: String(mine.uid) });
        expect([...api.validTargets()]).toEqual(['face']);
        tap(api, { face: '1' });
        await flushPromises();

        expect(send).toHaveBeenCalledWith(1, { type: 'attack', attacker: mine.uid, target: 'face' });
        expect(api.state.value.channels[1].viewers).toBeLessThan(20);
        wrapper.unmount();
    });

    it('CAP11_F01_AC08 un 422 no cambia el estado, avisa y deja volver a intentarlo', async () => {
        const prepare = (st) => setHand(st, 0, ['streamer']);
        const rejected = Object.assign(new Error('422'), { response: { status: 422, data: { error: 'illegal_action' } } });
        const send = vi.fn().mockRejectedValue(rejected);
        const { api, wrapper } = mountMatch(send, prepare);
        const before = api.state.value;

        tap(api, { hand: '0' });
        await flushPromises();

        expect(api.state.value).toBe(before);
        expect(api.ui.busy).toBe(false);
        expect(api.chat.value.at(-1).text).toBe('No se ha podido aplicar, inténtalo de nuevo.');
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP11_F01_AC11 sin respuesta se reintenta una vez con el mismo seq', async () => {
        const prepare = (st) => setHand(st, 0, ['streamer']);
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        const send = vi.fn().mockRejectedValueOnce(new Error('Network Error')).mockResolvedValue(afterAction(server, 1, { type: 'play', handIndex: 0, targets: [] }));
        const { api, wrapper } = mountMatch(send, prepare);

        tap(api, { hand: '0' });
        await flushPromises();

        expect(send.mock.calls.map((call) => call[0])).toEqual([1, 1]);
        expect(api.state.value.channels[0].board).toHaveLength(1);
        wrapper.unmount();
    });

    it('CAP11_F01_AC08 con la acción en vuelo no se envía otra', async () => {
        const prepare = (st) => setHand(st, 0, ['streamer', 'hottub']);
        const server = newMatch(9);
        giveTurn(server, 0);
        prepare(server);
        let release;
        const send = vi.fn().mockReturnValue(new Promise((resolve) => (release = resolve)));
        const { api, wrapper } = mountMatch(send, prepare);

        tap(api, { hand: '0' });
        tap(api, { hand: '1' });
        expect(api.myTurn()).toBe(false);
        expect(send).toHaveBeenCalledTimes(1);
        release(afterAction(server, 1, { type: 'play', handIndex: 0, targets: [] }));
        await flushPromises();
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('v0.6/02 la siguiente carta se puede jugar en cuanto llega la respuesta de la anterior, sin esperar a su animación', async () => {
        const prepare = (state) => {
            giveTurn(state, 0);
            setHand(state, 0, ['streamer', 'streamer']);
        };
        const first = newMatch(9);
        prepare(first);
        const { state: after, events } = applyAction(first, { type: 'play', handIndex: 0, targets: [] });
        const send = vi.fn().mockResolvedValue(respond(after, 1, events));
        const { api, wrapper } = mountMatch(send, prepare);
        expect(api.canPlayCard(0)).toBe(true);

        api.ui.peek = { type: 'hand', idx: 0 };
        api.playPeeked();
        await flushPromises();

        expect(send).toHaveBeenCalledTimes(1);
        expect(api.ui.busy).toBe(false);
        expect(api.ui.anim).toBe(false);
        expect(api.canPlayCard(0)).toBe(true);
        wrapper.unmount();
    });
});
