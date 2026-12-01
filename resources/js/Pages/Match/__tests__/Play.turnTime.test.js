// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { createMatch, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { cards, PLAIN_DECK } from '../../../Game/engine/__tests__/helpers.js';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
// happy-dom no trae canvas 2D: un contexto que ignora todo basta para montar las cartas.
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));

afterEach(() => vi.useRealTimers());

/** Partida entre amigos vista por el canal 1, con el turno de `cur` y `turnEndsIn` ms de plazo según la hora del servidor. */
function mountFriend({ cur, turnEndsIn }) {
    const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });
    state.cur = cur;

    return mount(Play, {
        props: { matchId: 1, seq: 2, view: viewFor(state, 1), legalActions: legalActionsFor(state, 1), channel: 1, friend: true, rivalNick: 'Luis', turnEndsIn, countdownSeconds: 15 },
    });
}

describe('el tiempo de turno en la pantalla (CAP18-F02-AC04)', () => {
    it('CAP18_F02_AC04 con 12 s de plazo pinta la cuenta atrás, para quien tiene el turno y para quien espera', async () => {
        vi.useFakeTimers();
        for (const [cur, text] of [[1, 'Se acaba tu tiempo'], [0, 'Al rival se le acaba el tiempo']]) {
            const wrapper = mountFriend({ cur, turnEndsIn: 12000 });
            await flushPromises();

            const countdown = wrapper.get('[data-testid=countdown]');
            expect(countdown.get('.countdown-num').text()).toBe('12');
            expect(countdown.text()).toContain(text);
            wrapper.unmount();
        }
    });

    it('CAP18_F02_AC04 con más de 15 s o sin plazo no pinta nada, y el botón de pasar turno sigue ahí', async () => {
        vi.useFakeTimers();
        for (const turnEndsIn of [40000, null]) {
            const wrapper = mountFriend({ cur: 1, turnEndsIn });
            await flushPromises();

            expect(wrapper.find('[data-testid=countdown]').exists()).toBe(false);
            expect(wrapper.find('[data-testid=end-turn]').exists()).toBe(true);
            wrapper.unmount();
        }
    });

    it('CAP18_F02_AC04 la cuenta atrás cambia cada segundo y desaparece al agotarse el plazo', async () => {
        vi.useFakeTimers();
        const wrapper = mountFriend({ cur: 1, turnEndsIn: 3000 });
        await flushPromises();
        expect(wrapper.get('.countdown-num').text()).toBe('3');

        await vi.advanceTimersByTimeAsync(2000);
        expect(wrapper.get('.countdown-num').text()).toBe('1');
        await vi.advanceTimersByTimeAsync(1000);
        expect(wrapper.find('[data-testid=countdown]').exists()).toBe(false);
        wrapper.unmount();
    });
});
