// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { applyActionAs, createMatch, eventSlugs, filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { cards, PLAIN_DECK, setBoard, setHand } from '../../engine/__tests__/helpers.js';
import { lunge } from '../effects.js';
import { AI_FIRST_PAUSE_MS, aiAttackOf } from '../aiSteps.js';
import { reloadView } from '../reloadView.js';
import { logLines, makeNameOf } from '../describe.js';
import { reactionsFor } from '../chat.js';
import { visualsFor } from '../visuals.js';
import { useMatch } from '../useMatch.js';

vi.mock('../effects.js', async (importOriginal) => ({ ...(await importOriginal()), lunge: vi.fn(() => Promise.resolve()) }));

// Estos tests miden el ritmo del turno sin la carta en escena (la cubre rivalPlay.test.js): su duración vale 0 y no se muestra.
vi.mock('../rivalPlay.js', async (importOriginal) => ({ ...(await importOriginal()), sceneMs: () => 0 }));

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

const HEX = '0123456789abcdef0123456789abcdef';
const DECK_B = ['streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku', 'mldr', 'tonacho', 'chungus', 'lucille', 'raid', 'twitch', 'ibai', 'grefg', 'dross', 'callate', 'piromancia', 'horcus', 'espectador', 'roedor'];
const MATCH_ID = 5;

afterEach(() => {
    vi.useRealTimers();
    lunge.mockClear();
});

/** Lo que haría el servidor al aplicar la acción de `channel`: el mensaje que recibe el rival y el estado siguiente. */
function advance(state, channel, action, seq) {
    const result = applyActionAs(state, channel, action);
    const events = filterEvents(result.events, 1 - channel);
    const view = viewFor(result.state, 1 - channel, eventSlugs(events));

    return { state: result.state, message: { matchId: MATCH_ID, seq, steps: [{ events, view }], legalActions: legalActionsFor(result.state, 1 - channel) } };
}

/** Echo falso: guarda los oyentes y deja emitirlos (Reverb real queda para la prueba manual con dos navegadores). */
function fakeEcho() {
    const listeners = {};
    const subscribed = [];
    const channel = {
        listen(event, fn) { listeners[event] = fn; return channel; },
        stopListening: vi.fn((event) => delete listeners[event]),
        subscribed: (fn) => subscribed.push(fn),
    };

    return { listeners, subscribed, channel, private: vi.fn(() => channel), emit: (message) => listeners['.MatchAdvanced']?.(message) };
}

/** Monta la pantalla del jugador `me` en el canal `me` de una partida entre dos personas con el turno en el otro canal. */
async function setup({ me = 1, turn = 1 - me, send = vi.fn(), fetchView = vi.fn().mockResolvedValue(null), reduced = false } = {}) {
    window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
    const state = createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed: HEX });
    state.cur = turn;
    state.channels[turn].bits = 10;
    state.channels[turn].maxBits = 10;
    setHand(state, turn, ['streamer', 'hottub']);
    setBoard(state, me, ['garmy']);
    const echo = fakeEcho();
    const initial = { seq: 0, view: viewFor(state, me), legalActions: legalActionsFor(state, me), events: [] };
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial, send, root: ref(document.createElement('div')), layer: ref(null), channel: me, friend: true, matchId: MATCH_ID, userId: 42, echo, fetchView });

            return () => h('div');
        },
    }));

    // Al montar se pide una vez el estado visible (puede haberse perdido algo entre servir la página y escuchar): se descarta aquí.
    await flushPromises();
    expect(fetchView).toHaveBeenCalledTimes(1);
    fetchView.mockClear();

    return { api, wrapper, state, echo, fetchView, me };
}

const playFirst = (state, channel) => advance(state, channel, legalActionsFor(state, channel).find((a) => a.type === 'play'), 1);

describe('la acción del rival por websocket (CAP18-F02-AC02)', () => {
    it('CAP18_F02_AC02 escucha su canal privado y reproduce los pasos como el turno de la IA (700 ms, embestida, estado final y turno)', async () => {
        vi.useFakeTimers();
        const { api, wrapper, state, echo } = await setup();
        expect(echo.private).toHaveBeenCalledWith('player.42');
        expect(api.myTurn()).toBe(false); // el turno es del rival: sin botones
        const { message } = playFirst(state, 0);

        echo.emit(message);
        await flushPromises();
        expect(api.ui.busy).toBe(true); // mientras se reproduce, la mesa está bloqueada
        await vi.advanceTimersByTimeAsync(AI_FIRST_PAUSE_MS - 1);
        expect(api.state.value.channels[0].board).toHaveLength(0); // aún en la pausa
        await vi.advanceTimersByTimeAsync(1);
        expect(api.state.value.channels[0].board).toHaveLength(1);
        expect(api.state.value.channels[0].hand).toBeUndefined(); // nunca su mano
        await vi.advanceTimersByTimeAsync(2000);
        expect(api.ui.busy).toBe(false);
        expect(api.state.value.cur).toBe(0);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 el ataque del rival embiste contra mi cara (face de mi canal) y le toca a mí al pasar turno', async () => {
        vi.useFakeTimers();
        const { api, wrapper, state, echo, me } = await setup();
        setBoard(state, 0, ['streamer']);
        const attack = advance(state, 0, { type: 'attack', attacker: state.channels[0].board[0].uid, target: 'face' }, 1);
        expect(aiAttackOf(attack.message.steps[0].events, me)).toEqual({ attacker: String(state.channels[0].board[0].uid), target: `face${me}` });
        const end = advance(attack.state, 0, { type: 'endTurn' }, 2);

        echo.emit(attack.message);
        echo.emit(end.message);
        await vi.advanceTimersByTimeAsync(10000);

        expect(lunge).toHaveBeenCalledWith(expect.anything(), String(state.channels[0].board[0].uid), `face${me}`);
        expect(api.state.value.cur).toBe(me);
        expect(api.state.value.channels[me].viewers).toBe(attack.state.channels[me].viewers);
        expect(api.myTurn()).toBe(true); // ahora sí, sus botones
        expect(api.hint.value).not.toContain('rival');
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 aplica por seq y descarta los repetidos y los anteriores sin pedir nada al servidor', async () => {
        const { api, wrapper, state, echo, fetchView } = await setup({ reduced: true });
        const first = playFirst(state, 0);
        const second = advance(first.state, 0, { type: 'endTurn' }, 2);

        echo.emit(first.message);
        echo.emit(first.message); // repetido
        echo.emit(second.message);
        echo.emit(first.message); // llega tarde: ya aplicado
        await flushPromises();

        expect(fetchView).not.toHaveBeenCalled();
        expect(api.state.value.cur).toBe(1);
        expect(api.state.value.channels[0].board).toHaveLength(1);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 un hueco de seq pide el estado visible al servidor y sigue desde ahí', async () => {
        const { api, wrapper, state, echo, fetchView } = await setup({ reduced: true });
        const first = playFirst(state, 0);
        const second = advance(first.state, 0, { type: 'endTurn' }, 2);
        const third = advance(second.state, 1, { type: 'endTurn' }, 3); // lo hace el otro: el servidor lo manda a quien juega 0
        // El navegador del canal 1 se pierde el seq 1 y 2 y recibe el 3 de otra acción suya: aquí, uno futuro cualquiera.
        const future = { ...third.message, seq: 3 };
        fetchView.mockResolvedValueOnce({ seq: 2, view: viewFor(second.state, 1), legalActions: legalActionsFor(second.state, 1) });

        echo.emit(future);
        await flushPromises();

        expect(fetchView).toHaveBeenCalledTimes(1);
        expect(api.state.value.cur).toBe(1);
        expect(api.state.value.channels[0].board).toHaveLength(1); // estado del servidor
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 tras resincronizar, el siguiente seq vuelve a aplicarse en orden', async () => {
        const { api, wrapper, state, echo, fetchView } = await setup({ reduced: true });
        const first = playFirst(state, 0);
        const second = advance(first.state, 0, { type: 'endTurn' }, 2);
        fetchView.mockResolvedValueOnce({ seq: 1, view: viewFor(first.state, 1), legalActions: [] });

        echo.emit({ ...second.message, seq: 2, matchId: MATCH_ID, steps: [] }); // carga demasiado grande: sin pasos -> resincroniza
        await flushPromises();
        expect(fetchView).toHaveBeenCalledTimes(1);
        expect(api.state.value.cur).toBe(0); // el servidor dijo seq 1 (aún turno del rival)

        echo.emit(second.message); // seq 2: el siguiente
        await flushPromises();
        expect(api.state.value.cur).toBe(1);
        expect(fetchView).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 al quedar suscrito (o reconectar) se resincroniza otra vez', async () => {
        const { wrapper, echo, fetchView } = await setup({ reduced: true });

        echo.subscribed.forEach((fn) => fn());
        await flushPromises();

        expect(fetchView).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 si la acción llegó entre servir la página y escuchar, el resync inicial la recoge sin esperar a `subscribed`', async () => {
        const { state } = await setup({ reduced: true }); // monta una vez para tener el estado de partida
        const first = playFirst(state, 0);
        const end = advance(first.state, 0, { type: 'endTurn' }, 2);
        const echo = fakeEcho();
        const fetchView = vi.fn().mockResolvedValue({ seq: 2, view: viewFor(end.state, 1), legalActions: legalActionsFor(end.state, 1) });
        let api;
        const wrapper = mount(defineComponent({
            setup() {
                api = useMatch({
                    initial: { seq: 0, view: viewFor(state, 1), legalActions: [], events: [] }, send: vi.fn(), root: ref(null), layer: ref(null),
                    channel: 1, friend: true, matchId: MATCH_ID, userId: 42, echo, fetchView,
                });

                return () => h('div');
            },
        }));
        await flushPromises(); // `subscribed` no se dispara: el canal ya estaba suscrito (Pusher no repite `subscription_succeeded`)

        expect(fetchView).toHaveBeenCalledTimes(1);
        expect(api.state.value.cur).toBe(1);
        expect(api.myTurn()).toBe(true); // era el endTurn del rival: ya le toca
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 un fallo de red de Inertia (no rechaza: onNetworkError y onFinish) no cuelga la cola del rival', async () => {
        const router = { reload: vi.fn((options) => { options.onNetworkError?.(new Error("red")); options.onFinish?.(); }) };
        const { api, wrapper, state, echo, fetchView } = await setup({ reduced: true });
        fetchView.mockImplementationOnce(() => reloadView(router));
        echo.subscribed.forEach((fn) => fn());
        await flushPromises();
        expect(router.reload).toHaveBeenCalledTimes(1);

        const { message } = playFirst(state, 0);
        echo.emit(message);
        await flushPromises();
        expect(api.state.value.channels[0].board).toHaveLength(1); // la cola siguió
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 reloadView resuelve con null cuando Inertia solo llama a onFinish y con las props si hay onSuccess', async () => {
        const failing = { reload: (options) => { options.onHttpException?.({}); options.onFinish?.(); } };
        const colgada = new Promise((resolve) => setTimeout(() => resolve('colgada'), 50));
        expect(await Promise.race([reloadView(failing), colgada])).toBeNull();

        const ok = { reload: (options) => { options.onSuccess({ props: { seq: 4 } }); options.onFinish?.(); } };
        expect(await reloadView(ok)).toEqual({ seq: 4 });
    });

    it('CAP18_F02_AC02 la respuesta HTTP propia que llega después de una resincronización más nueva no hace retroceder el estado', async () => {
        let release;
        const send = vi.fn(() => new Promise((resolve) => (release = resolve)));
        const { api, wrapper, state, echo, fetchView } = await setup({ me: 0, turn: 0, reduced: true, send });
        const own = applyActionAs(state, 0, { type: 'endTurn' });
        const later = advance(own.state, 1, { type: 'endTurn' }, 2);
        fetchView.mockResolvedValueOnce({ seq: 2, view: viewFor(later.state, 0), legalActions: legalActionsFor(later.state, 0) });

        const pending = api.endTurn(); // mi HTTP sigue en vuelo...
        await flushPromises();
        echo.emit({ ...later.message, seq: 3 }); // ...y llega un hueco: la resincronización trae el seq 2
        await flushPromises();
        expect(api.state.value.cur).toBe(0);

        release({ seq: 1, events: [], steps: [], view: viewFor(own.state, 0), legalActions: legalActionsFor(own.state, 0), over: null });
        await pending;
        await flushPromises();

        expect(api.state.value.cur).toBe(0); // no vuelve al seq 1 (turno del rival)
        expect(api.myTurn()).toBe(true);
        wrapper.unmount();
    });

    it('CAP18_F02_AC02 ignora lo de otra partida y deja de escuchar al salir de la pantalla', async () => {
        const { api, wrapper, state, echo, fetchView } = await setup({ reduced: true });
        const { message } = playFirst(state, 0);

        echo.emit({ ...message, matchId: 999 });
        await flushPromises();
        expect(api.state.value.channels[0].board).toHaveLength(0);

        wrapper.unmount();
        expect(echo.channel.stopListening).toHaveBeenCalledWith('.MatchAdvanced', expect.any(Function));
        echo.subscribed.forEach((fn) => fn()); // un resync pendiente de un oyente retirado no hace nada
        await flushPromises();
        expect(fetchView).not.toHaveBeenCalled();
    });

    it('CAP18_F02_AC02 contra la IA no se abre ningún canal de tiempo real', () => {
        const echo = fakeEcho();
        const state = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: 3 });
        const wrapper = mount(defineComponent({
            setup() {
                useMatch({ initial: { seq: 0, view: viewFor(state, 0), legalActions: [], events: [] }, send: vi.fn(), root: ref(null), layer: ref(null), echo });

                return () => h('div');
            },
        }));

        expect(echo.private).not.toHaveBeenCalled();
        wrapper.unmount();
    });
});

describe('el chat del directo desde el punto de vista de cada jugador (CAP18-F02-AC07)', () => {
    it('CAP18_F02_AC07 el mismo evento dice «Tu canal» a quien juega y «El rival» al otro, y viceversa en el canal 1', () => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, DECK_B], humans: [0, 1], seed: HEX });
        setHand(state, state.cur, ['streamer']);
        state.channels[state.cur].bits = 10;
        const channel = state.cur;
        const { events } = applyActionAs(state, channel, legalActionsFor(state, channel).find((a) => a.type === 'play'));
        const nameOf = makeNameOf(state, state, events, state.cards);

        expect(logLines(events, nameOf, state.cards, channel)[0]).toBe('Tu canal juega Streamer.');
        expect(logLines(events, nameOf, state.cards, 1 - channel)[0]).toBe('El rival juega Streamer.');
        expect(reactionsFor(events, nameOf, state.cards, channel)[0].ctx.mine).toBe(true);
        expect(reactionsFor(events, nameOf, state.cards, 1 - channel)[0].ctx.mine).toBe(false);
        // El aviso de turno y el daño a la cara respetan quién mira.
        const turn = [{ type: 'turnStart', channel: 1 }];
        expect(visualsFor(turn, {}, 1).floats[0].text).toBe('TU TURNO');
        expect(visualsFor(turn, {}, 0).floats[0].text).toBe('TURNO RIVAL');
        const hit = [{ type: 'damage', target: 'face', channel: 1, amount: 3 }];
        expect(reactionsFor(hit, () => '', {}, 0)[0].type).toBe('hit'); // el canal 1 recibe: lo ve como golpe al rival
        expect(reactionsFor(hit, () => '', {}, 1)[0].type).toBe('gotHit'); // el canal 1 es quien mira: le han pegado
    });

    it('CAP18_F02_AC07 en cada navegador el chat y el registro reaccionan a la acción del rival', async () => {
        for (const me of [0, 1]) {
            const { api, wrapper, state, echo } = await setup({ me, reduced: true });
            const { message } = playFirst(state, 1 - me);

            echo.emit(message);
            await flushPromises();

            const lines = api.chat.value.filter((x) => x.sys).map((x) => x.text);
            expect(lines).toContain('El rival juega Streamer.');
            expect(lines.join('\n')).not.toContain('Tu canal juega');
            wrapper.unmount();
        }
    });
});
