// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { applyActionAs, createMatch, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { cards, PLAIN_DECK } from '../../engine/__tests__/helpers.js';
import { useMatch } from '../useMatch.js';
import { useTurnTime } from '../useTurnTime.js';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

const HEX = '0123456789abcdef0123456789abcdef';
const DECK_B = ['streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille', 'raid', 'twitch', 'ibai', 'grefg', 'dross', 'callate', 'piromancia', 'horcus', 'espectador', 'roedor'];
const MATCH_ID = 5;

afterEach(() => vi.useRealTimers());

/** Monta el composable en un componente y devuelve su API. */
function mountTurnTime(options) {
    let api;
    const wrapper = mount(defineComponent({ setup() { api = useTurnTime(options); return () => h('div'); } }));

    return { api, wrapper };
}

describe('la cuenta atrás del tiempo de turno (CAP18-F02-AC04)', () => {
    it('CAP18_F02_AC04 solo se ve en los últimos 15 s, con los segundos que quedan según el servidor', async () => {
        vi.useFakeTimers();
        const { api, wrapper } = mountTurnTime({});

        api.set(20000);
        expect(api.visible.value).toBe(false);
        await vi.advanceTimersByTimeAsync(4750);
        expect(api.visible.value).toBe(false); // quedan 15,25 s: aún no
        await vi.advanceTimersByTimeAsync(500);
        expect(api.visible.value).toBe(true);
        expect(api.seconds.value).toBe(15);
        await vi.advanceTimersByTimeAsync(10000);
        expect(api.seconds.value).toBe(5);
        await vi.advanceTimersByTimeAsync(5000);
        expect(api.visible.value).toBe(false); // se agotó: el servidor es quien pasa el turno
        wrapper.unmount();
    });

    it('CAP18_F02_AC04 un plazo nuevo del servidor reinicia la cuenta y sin plazo no hay cuenta atrás', async () => {
        vi.useFakeTimers();
        const { api, wrapper } = mountTurnTime({});
        api.set(10000);
        expect(api.visible.value).toBe(true);

        api.set(75000); // llegó el turno siguiente
        expect(api.visible.value).toBe(false);
        api.set(null); // partida contra la IA o terminada
        expect(api.visible.value).toBe(false);
        expect(api.seconds.value).toBeNull();
        wrapper.unmount();
    });

    it('CAP18_F02_AC04 suena un tic por segundo en la cuenta atrás (el sonido lo filtra quien lo reproduce)', async () => {
        vi.useFakeTimers();
        const onTick = vi.fn();
        const { api, wrapper } = mountTurnTime({ onTick });

        api.set(3000);
        await vi.advanceTimersByTimeAsync(3000);

        expect(onTick.mock.calls.map(([s]) => s)).toEqual([3, 2, 1]);
        wrapper.unmount();
    });

    it('GAP-052 si no llega nada vuelve a pedir el estado a los 3, 10, 30 y 65 s del plazo, y ni uno más', async () => {
        vi.useFakeTimers();
        const onStale = vi.fn();
        const { api, wrapper } = mountTurnTime({ onStale });
        api.set(1000);
        await vi.advanceTimersByTimeAsync(1000); // vence el plazo

        const calls = [];
        for (const second of [3, 10, 30, 65]) {
            await vi.advanceTimersByTimeAsync((second - (calls.at(-1) ?? 0)) * 1000 - 1);
            expect(onStale).toHaveBeenCalledTimes(calls.length);
            await vi.advanceTimersByTimeAsync(1);
            calls.push(second);
            expect(onStale).toHaveBeenCalledTimes(calls.length);
        }
        await vi.advanceTimersByTimeAsync(600000);
        expect(onStale).toHaveBeenCalledTimes(4);
        wrapper.unmount();
    });

    it('GAP-052 si vence y no llega nada, pide el estado al servidor un poco después; un plazo nuevo lo cancela', async () => {
        vi.useFakeTimers();
        const onStale = vi.fn();
        const { api, wrapper } = mountTurnTime({ onStale });
        api.set(2000);

        await vi.advanceTimersByTimeAsync(2000 + 2999);
        expect(onStale).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(1);
        expect(onStale).toHaveBeenCalledTimes(1);

        api.set(75000); // llegó el turno nuevo: no se piden más
        await vi.advanceTimersByTimeAsync(70000);
        expect(onStale).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });
});

/** Monta la pantalla del canal 1 con el turno en el canal 0 y 12 s de plazo según el servidor. */
async function setup(turnEndsIn = 12000) {
    const state = createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed: HEX });
    state.cur = 0;
    const echo = { listeners: {} };
    echo.channel = { listen: (e, fn) => { echo.listeners[e] = fn; return echo.channel; }, stopListening() {}, subscribed() {} };
    echo.private = () => echo.channel;
    const initial = { seq: 0, view: viewFor(state, 1), legalActions: legalActionsFor(state, 1), events: [], turnEndsIn, countdownSeconds: 15 };
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({
                initial, send: vi.fn(), root: ref(document.createElement('div')), layer: ref(null), channel: 1, friend: true, matchId: MATCH_ID, userId: 42, echo, fetchView: vi.fn().mockResolvedValue(null),
            });

            return () => h('div');
        },
    }));
    await flushPromises();

    return { api, wrapper, state, echo };
}

describe('la cuenta atrás en la pantalla de la partida (CAP18-F02-AC04)', () => {
    it('CAP18_F02_AC04 la cuenta atrás aparece en los últimos 15 s, se renueva con el plazo del mensaje del rival y se apaga al terminar', async () => {
        vi.useFakeTimers();
        const { api, wrapper, state, echo } = await setup();
        expect(api.turnTime.visible.value).toBe(true);
        expect(api.turnTime.seconds.value).toBe(12);

        // El rival pasa turno: el mensaje trae el plazo del turno siguiente (75 s) según la hora del servidor.
        const result = applyActionAs(state, 0, { type: 'endTurn' });
        const events = filterEvents(result.events, 1);
        echo.listeners['.MatchAdvanced']({
            matchId: MATCH_ID, seq: 1, steps: [{ events, view: viewFor(result.state, 1, eventSlugs(events)) }], legalActions: legalActionsFor(result.state, 1), turnEndsIn: 75000,
        });
        await vi.advanceTimersByTimeAsync(10000);
        expect(api.turnTime.visible.value).toBe(false);

        await vi.advanceTimersByTimeAsync(50000); // quedan 15 s: otra vez a la vista
        expect(api.turnTime.visible.value).toBe(true);

        // Fin de partida por abandono: sin plazo.
        const over = { ...viewFor(result.state, 1), over: 'win', overReason: 'forfeit' };
        echo.listeners['.MatchAdvanced']({ matchId: MATCH_ID, seq: 2, steps: [{ events: [], view: over }], legalActions: [], turnEndsIn: null });
        await vi.advanceTimersByTimeAsync(5000);
        expect(api.turnTime.visible.value).toBe(false);
        expect(api.state.value.over).toBe('win');
        wrapper.unmount();
    });

    it('CAP18_F02_AC04 la partida sin plazo (contra la IA) no muestra cuenta atrás', async () => {
        vi.useFakeTimers();
        const { api, wrapper } = await setup(null);
        await vi.advanceTimersByTimeAsync(120000);
        expect(api.turnTime.visible.value).toBe(false);
        wrapper.unmount();
    });
});
