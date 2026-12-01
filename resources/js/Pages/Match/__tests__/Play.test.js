// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { createMatch, filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { cards, giveTurn, newMatch, PLAIN_DECK } from '../../../Game/engine/__tests__/helpers.js';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
// happy-dom no trae canvas 2D: un contexto que ignora todo basta para montar las cartas.
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route =(name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));

/** Monta la pantalla con una partida ya terminada (como al recargar tras el fin). */
function mountFinished(reward, xp = null, levelUp = null) {
    const state = newMatch(9);
    giveTurn(state, 0);
    state.over = 'win';
    const props = {
        matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0), reward, xp, levelUp,
    };

    return mount(Play, { props });
}

describe('pantalla de la partida', () => {
    it('CAP11_F02_AC01 la pantalla de fin recibe la recompensa y muestra «+N monedas»', () => {
        const wrapper = mountFinished({ coins: 100, dailyCapReached: false });

        expect(wrapper.get('[data-testid=reward-coins]').text()).toBe('+100 monedas');
    });

    it('CAP13_F01_AC01 la pantalla de fin recibe la xp y muestra «+N XP»', () => {
        const wrapper = mountFinished({ coins: 100, dailyCapReached: false }, 45);

        expect(wrapper.get('[data-testid=reward-xp]').text()).toBe('+45 XP');
    });

    it('CAP13_F01_AC03 la pantalla de fin recibe levelUp y muestra «¡Nivel N!»', () => {
        const wrapper = mountFinished({ coins: 100, dailyCapReached: false }, 45, { from: 1, level: 2, levels: [2], coins: 200 });

        expect(wrapper.get('[data-testid=level-up]').text()).toBe('¡Nivel 2!');
        expect(wrapper.get('[data-testid=level-up-coins]').text()).toBe('+200 monedas por subir de nivel');
    });

    it('CAP11_F02_AC02 sin monedas por el tope muestra el aviso', () => {
        const wrapper = mountFinished({ coins: 0, dailyCapReached: true });

        expect(wrapper.get('[data-testid=reward-cap]').text()).toContain('máximo de monedas de hoy');
    });

    it('CAP18_F02_AC02 en una partida entre amigos el canal 1 ve «Tú» en su canal, el turno bien dicho y sin «Nueva partida»', () => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });
        for (const [cur, turn] of [[1, 'Tu turno'], [0, 'Turno del rival']]) {
            state.cur = cur;
            const wrapper = mount(Play, {
                props: { matchId: 1, seq: 2, view: viewFor(state, 1), legalActions: legalActionsFor(state, 1), channel: 1, friend: true, rivalNick: 'Luis' },
            });

            expect(wrapper.get('[data-testid=turn]').text()).toContain(turn);
            expect(wrapper.text()).toContain('Tú contra Luis');
            expect(wrapper.text()).toContain('Canal de Luis');
            expect(wrapper.text()).not.toContain('IA');
            expect(wrapper.find('[data-testid=new-game]').exists()).toBe(false);
            // Mi mano (canal 1) en pantalla; mi canal es el de abajo.
            expect(wrapper.findAll('[data-testid=hand] [data-hand]')).toHaveLength(state.channels[1].hand.length);
            wrapper.unmount();
        }
    });

    it('CAP18_F02_AC02 al terminar una partida entre amigos no hay «Otra partida» (crearía una contra la IA) y sí «Volver al menú»', () => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });
        state.over = 'win';
        const props = { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: [], channel: 0, friend: true, rivalNick: 'Luis' };

        const wrapper = mount(Play, { props });
        expect(wrapper.find('[data-testid=again]').exists()).toBe(false);
        expect(wrapper.find('[data-testid=back]').exists()).toBe(true);

        const single = mount(Play, { props: { ...props, friend: false } });
        expect(single.find('[data-testid=again]').exists()).toBe(true);
    });
    const friendProps = (extra = {}) => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });

        return { state, props: { matchId: 1, seq: 2, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), channel: 0, friend: true, rivalNick: 'Luis', ...extra } };
    };

    it('CAP18_F02_AC06 con el rival desconectado muestra «Esperando a <nick>» con la cuenta atrás y el turno sigue (sin v-html)', () => {
        const { props } = friendProps({ rivalAway: { secondsLeft: 105 } });
        const wrapper = mount(Play, { props });

        expect(wrapper.get('[data-testid=away]').text()).toBe('Esperando a Luis… 1:45');
        expect(wrapper.get('[data-testid=turn]').exists()).toBe(true);
        wrapper.unmount();

        const nick = mount(Play, { props: { ...props, rivalNick: '<b>x</b>' } });
        expect(nick.get('[data-testid=away]').element.innerHTML).not.toContain('<b>');
        nick.unmount();
        expect(mount(Play, { props: friendProps().props }).find('[data-testid=away]').exists()).toBe(false);
    });

    it('CAP18_F02_AC06 con el banner de rival desconectado el turno sigue: las acciones legales y «Pasar turno» siguen activas', () => {
        const { state, props } = friendProps({ rivalAway: { secondsLeft: 90 } });
        state.cur = 0;
        const wrapper = mount(Play, { props: { ...props, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0) } });

        expect(wrapper.find('[data-testid=away]').exists()).toBe(true);
        expect(wrapper.get('[data-testid=turn]').text()).toContain('Tu turno');
        expect(wrapper.get('[data-testid=end-turn]').attributes('disabled')).toBeUndefined();
        wrapper.unmount();
    });

    it('CAP18_F02_AC06 la partida terminada por abandono dice quién se desconectó y no muestra el aviso de espera', () => {
        const { state, props } = friendProps({ rivalAway: { secondsLeft: 5 } });
        state.over = 'win';
        state.overReason = 'forfeit';
        const wrapper = mount(Play, { props: { ...props, view: viewFor(state, 0) } });

        expect(wrapper.get('[data-testid=end-message]').text()).toBe('Tu rival se ha desconectado y pierde por abandono.');
        expect(wrapper.find('[data-testid=away]').exists()).toBe(false);
        state.over = 'lose';
        const lost = mount(Play, { props: { ...props, view: viewFor(state, 0) } });
        expect(lost.get('[data-testid=end-message]').text()).toContain('Has perdido por abandono');
    });
});
