// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { applyActionAs, createMatch, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { cards, PLAIN_DECK } from '../../engine/__tests__/helpers.js';
import { createSeqPoll, POLL_MS } from '../rivalFeed.js';
import { useMatch } from '../useMatch.js';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

const HEX = '0123456789abcdef0123456789abcdef';
const DECK_B = ['streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille', 'raid', 'twitch', 'ibai', 'grefg', 'dross', 'callate', 'piromancia', 'horcus', 'espectador', 'roedor'];

const setHidden = (hidden) => {
    Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => (hidden ? 'hidden' : 'visible') });
    document.dispatchEvent(new Event('visibilitychange'));
};

afterEach(() => {
    vi.useRealTimers();
    setHidden(false);
});

/** Monta la pantalla del canal 1 (entre amigos) con el turno en el canal 0; el rival pasa turno en el servidor pero el aviso se pierde. */
async function setup({ friend = true, fetchSeq = vi.fn().mockResolvedValue(0) } = {}) {
    const state = createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed: HEX });
    state.cur = 0;
    const result = applyActionAs(state, 0, { type: 'endTurn' });
    const events = filterEvents(result.events, 1);
    const fresh = { seq: 1, view: viewFor(result.state, 1, eventSlugs(events)), legalActions: legalActionsFor(result.state, 1) };
    const fetchView = vi.fn().mockResolvedValue(null); // al montar no hay nada nuevo
    const echo = { private: () => ({ listen() { return this; }, stopListening() {}, subscribed() {} }) };
    const initial = { seq: 0, view: viewFor(state, 1), legalActions: legalActionsFor(state, 1), events: [], turnEndsIn: null, countdownSeconds: 15 };
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial, send: vi.fn(), root: ref(document.createElement('div')), layer: ref(null), channel: 1, friend, matchId: 5, userId: 42, echo, fetchView, fetchSeq });

            return () => h('div');
        },
    }));
    await flushPromises();
    fetchView.mockClear(); // el resync de montaje no cuenta
    fetchView.mockResolvedValue(fresh); // desde ahora el servidor va por delante

    return { api, wrapper, fetchSeq, fetchView, fresh };
}

describe('consulta de respaldo del seq (CAP18-F02-AC08)', () => {
    it('CAP18_F02_AC08 sin aviso por websocket, la consulta detecta el seq nuevo y resincroniza en 10 s como máximo', async () => {
        vi.useFakeTimers();
        const { api, wrapper, fetchSeq, fetchView } = await setup({ fetchSeq: vi.fn().mockResolvedValue(1) });
        expect(api.state.value.cur).toBe(0);

        await vi.advanceTimersByTimeAsync(POLL_MS - 1);
        expect(fetchSeq).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(1);
        expect(fetchSeq).toHaveBeenCalledTimes(1);
        expect(fetchView).toHaveBeenCalledTimes(1);
        expect(api.state.value.cur).toBe(1); // se puso al día sin recargar
        wrapper.unmount();
    });

    it('CAP18_F02_AC08 consulta cada 10 s y solo resincroniza si el seq del servidor es mayor', async () => {
        vi.useFakeTimers();
        const { wrapper, fetchSeq, fetchView } = await setup({ fetchSeq: vi.fn().mockResolvedValue(0) });

        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).toHaveBeenCalledTimes(3);
        expect(fetchView).not.toHaveBeenCalled(); // mismo seq: nada que pedir

        fetchSeq.mockResolvedValue(1);
        await vi.advanceTimersByTimeAsync(POLL_MS);
        expect(fetchView).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('CAP18_F02_AC08 una consulta fallida no resincroniza ni rompe el bucle', async () => {
        vi.useFakeTimers();
        const { wrapper, fetchSeq, fetchView } = await setup({ fetchSeq: vi.fn().mockRejectedValue(new Error('red')) });

        await vi.advanceTimersByTimeAsync(POLL_MS * 2);
        expect(fetchSeq).toHaveBeenCalledTimes(2);
        expect(fetchView).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('CAP18_F02_AC08 en la partida contra la IA no consulta', async () => {
        vi.useFakeTimers();
        const { wrapper, fetchSeq } = await setup({ friend: false });

        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('CAP18_F02_AC08 al desmontar la pantalla no queda ni un temporizador de la consulta', async () => {
        vi.useFakeTimers();
        const { wrapper, fetchSeq } = await setup();
        await vi.advanceTimersByTimeAsync(POLL_MS);
        wrapper.unmount();
        fetchSeq.mockClear();

        await vi.advanceTimersByTimeAsync(POLL_MS * 5);
        expect(fetchSeq).not.toHaveBeenCalled();
        expect(vi.getTimerCount()).toBe(0);
    });

    it('CAP18_F02_AC08 al terminar la partida deja de consultar', async () => {
        vi.useFakeTimers();
        const { api, wrapper, fetchSeq, fetchView, fresh } = await setup();
        fetchSeq.mockResolvedValue(1);
        fetchView.mockResolvedValue({ ...fresh, view: { ...fresh.view, over: 'win', overReason: 'forfeit' }, legalActions: [] });

        await vi.advanceTimersByTimeAsync(POLL_MS);
        expect(api.state.value.over).toBe('win');
        fetchSeq.mockClear();

        await vi.advanceTimersByTimeAsync(POLL_MS * 5);
        expect(fetchSeq).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('GAP-052 sustituida por la consulta de respaldo: vencer el plazo sin noticias ya no programa reconsultas propias', async () => {
        vi.useFakeTimers();
        const { api, wrapper, fetchView } = await setup();
        api.turnTime.set(1000);
        await vi.advanceTimersByTimeAsync(1000);
        fetchView.mockClear();

        await vi.advanceTimersByTimeAsync(POLL_MS - 1000 - 1);
        expect(fetchView).not.toHaveBeenCalled(); // antes se pedía a los 3 s del plazo
        wrapper.unmount();
    });
});

describe('la consulta se pausa con la pestaña oculta (CAP18-F02-AC08)', () => {
    const make = (extra = {}) => {
        const fetchSeq = extra.fetchSeq ?? vi.fn().mockResolvedValue(0);
        const poll = createSeqPoll({ seq: () => 0, resync: vi.fn().mockResolvedValue(), ...extra, fetchSeq });

        return { poll, fetchSeq };
    };

    it('CAP18_F02_AC08 oculta no consulta; al volver consulta enseguida y retoma el ritmo de 10 s', async () => {
        vi.useFakeTimers();
        const { poll, fetchSeq } = make();
        poll.start();

        setHidden(true);
        await vi.advanceTimersByTimeAsync(POLL_MS * 6);
        expect(fetchSeq).not.toHaveBeenCalled();
        expect(vi.getTimerCount()).toBe(0); // pausada de verdad, no solo ignorando los tics

        setHidden(false);
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchSeq).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(POLL_MS);
        expect(fetchSeq).toHaveBeenCalledTimes(2);
        poll.stop();
    });

    it('CAP18_F02_AC08 un aviso perdido mientras la pestaña estaba oculta se recupera al volver', async () => {
        vi.useFakeTimers();
        const resync = vi.fn().mockResolvedValue();
        const { poll } = make({ resync, fetchSeq: vi.fn().mockResolvedValue(3) });
        poll.start();
        setHidden(true);
        await vi.advanceTimersByTimeAsync(60000);

        setHidden(false);
        await vi.advanceTimersByTimeAsync(0);
        expect(resync).toHaveBeenCalledTimes(1);
        poll.stop();
    });

    it('CAP18_F02_AC08 no solapa peticiones: con una consulta en vuelo no lanza otra', async () => {
        vi.useFakeTimers();
        let release;
        const { poll, fetchSeq } = make({ fetchSeq: vi.fn(() => new Promise((r) => { release = r; })) });
        poll.start();

        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).toHaveBeenCalledTimes(1);
        release(0);
        await vi.advanceTimersByTimeAsync(POLL_MS);
        expect(fetchSeq).toHaveBeenCalledTimes(2);
        poll.stop();
    });

    it('CAP18_F02_AC08 stop es idempotente y no deja temporizadores ni oyentes', async () => {
        vi.useFakeTimers();
        const { poll, fetchSeq } = make();
        poll.start();
        poll.stop();
        poll.stop();
        setHidden(true);
        setHidden(false);
        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).not.toHaveBeenCalled();
        expect(vi.getTimerCount()).toBe(0);
    });

    it('CAP18_F02_AC08 al desmontar con una consulta en vuelo no resincroniza', async () => {
        vi.useFakeTimers();
        let release;
        const resync = vi.fn().mockResolvedValue();
        const { poll } = make({ resync, fetchSeq: vi.fn(() => new Promise((r) => { release = r; })) });
        poll.start();
        await vi.advanceTimersByTimeAsync(POLL_MS);

        poll.stop();
        release(9);
        await vi.advanceTimersByTimeAsync(0);
        expect(resync).not.toHaveBeenCalled();
    });

    it('CAP18_F02_AC08 si la partida termina con la consulta en vuelo no resincroniza', async () => {
        vi.useFakeTimers();
        let release;
        let over = false;
        const resync = vi.fn().mockResolvedValue();
        const { poll } = make({ resync, active: () => !over, fetchSeq: vi.fn(() => new Promise((r) => { release = r; })) });
        poll.start();
        await vi.advanceTimersByTimeAsync(POLL_MS);

        over = true;
        release(9);
        await vi.advanceTimersByTimeAsync(0);
        expect(resync).not.toHaveBeenCalled();
        poll.stop();
    });

    it('CAP18_F02_AC08 con una acción propia en vuelo no consulta; cuando acaba, retoma', async () => {
        vi.useFakeTimers();
        let busy = true;
        const { poll, fetchSeq } = make({ busy: () => busy });
        poll.start();

        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).not.toHaveBeenCalled();
        busy = false;
        await vi.advanceTimersByTimeAsync(POLL_MS);
        expect(fetchSeq).toHaveBeenCalledTimes(1);
        poll.stop();
    });

    it('CAP18_F02_AC08 start con la pestaña ya oculta no crea temporizador y al volver consulta enseguida', async () => {
        vi.useFakeTimers();
        setHidden(true);
        const { poll, fetchSeq } = make();
        poll.start();
        expect(vi.getTimerCount()).toBe(0);
        await vi.advanceTimersByTimeAsync(POLL_MS * 3);
        expect(fetchSeq).not.toHaveBeenCalled();

        setHidden(false);
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchSeq).toHaveBeenCalledTimes(1);
        poll.stop();
    });
});
