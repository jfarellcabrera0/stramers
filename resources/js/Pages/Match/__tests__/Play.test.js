// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { createMatch, filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { cards, giveTurn, newMatch, PLAIN_DECK } from '../../../Game/engine/__tests__/helpers.js';
import { router } from '@inertiajs/vue3';
import { resetInvitations, syncFromProps } from '../../../Components/Invitations/useInvitations.js';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
// happy-dom no trae canvas 2D: un contexto que ignora todo basta para montar las cartas.
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route =(name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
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

    const finishedFriend = (over = 'lose') => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });
        state.over = 'win'; // el motor guarda el del canal 0; el canal 1 lo ve invertido
        return mount(Play, { props: { matchId: 7, seq: 3, view: viewFor(state, over === 'lose' ? 1 : 0), legalActions: [], channel: over === 'lose' ? 1 : 0, friend: true, rivalNick: 'Luis' } });
    };

    it('CAP18_F03_AC01 cada jugador ve SU resultado, el nick del rival y ninguna recompensa ni logro', () => {
        const winner = finishedFriend('win');
        expect(winner.get('[data-testid=end-title]').text()).toBe('¡Has ganado!');
        const loser = finishedFriend('lose');
        expect(loser.get('[data-testid=end-title]').text()).toBe('Has perdido');
        expect(loser.get('[data-testid=end-rival]').text()).toBe('Contra Luis');
        for (const w of [winner, loser]) {
            for (const id of ['reward-coins', 'reward-xp', 'reward-cap', 'level-up', 'achievement']) expect(w.find(`[data-testid=${id}]`).exists()).toBe(false);
        }
    });

    it('CAP18_F03_AC03 «Revancha» solo en una partida entre amigos terminada y pide la revancha al servidor sin datos del cliente', async () => {
        const wrapper = finishedFriend('win');
        expect(wrapper.find('[data-testid=again]').exists()).toBe(false);

        await wrapper.get('[data-testid=rematch]').trigger('click');

        const call = router.post.mock.calls.at(-1);
        expect(call[0]).toBe('/match.rematch'); // route('match.rematch', 7): el rival lo decide el servidor
        expect(call[1]).toEqual({});
        // Contra la IA sigue «Otra partida» y no hay «Revancha».
        const state = newMatch(9);
        giveTurn(state, 0);
        state.over = 'win';
        const single = mount(Play, { props: { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: [] } });
        expect(single.find('[data-testid=rematch]').exists()).toBe(false);
        expect(single.find('[data-testid=again]').exists()).toBe(true);
    });

    it('CAP18_F03_AC03 si el servidor la rechaza se muestra su motivo y el botón vuelve a estar disponible', async () => {
        const wrapper = finishedFriend('win');
        await wrapper.get('[data-testid=rematch]').trigger('click');
        expect(wrapper.get('[data-testid=rematch]').attributes('disabled')).toBeDefined();

        const options = router.post.mock.calls.at(-1)[2];
        options.onError({ invitation: 'Luis ya está en una partida' });
        options.onFinish();
        await wrapper.vm.$nextTick();

        expect(wrapper.get('[data-testid=rematch-error]').text()).toBe('Luis ya está en una partida');
        expect(wrapper.get('[data-testid=rematch]').attributes('disabled')).toBeUndefined();
    });

    it('CAP18_F03_AC03 al enviarse la revancha quien la pide ve «Esperando a …» (el POST no navega: se sincroniza en onSuccess)', async () => {
        const wrapper = finishedFriend('win');
        await wrapper.get('[data-testid=rematch]').trigger('click');
        expect(wrapper.find('[data-testid=invitation-sent-text]').exists()).toBe(false);

        router.post.mock.calls.at(-1)[2].onSuccess({ props: { invitations: { received: [], sent: { invitationId: 5, toNick: 'Luis', expiresAt: new Date(Date.now() + 120000).toISOString() } } } });
        await wrapper.vm.$nextTick();

        expect(wrapper.get('[data-testid=invitation-sent-text]').text()).toBe('Esperando a Luis…');
    });

    it('CAP18_F03_AC03 el aviso de invitaciones solo se monta al terminar la partida entre amigos, no durante ella', async () => {
        const state = createMatch({ cards, decks: [PLAIN_DECK, PLAIN_DECK], humans: [0, 1], seed: '0123456789abcdef0123456789abcdef' });
        const running = mount(Play, { props: { matchId: 1, seq: 2, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), channel: 0, friend: true, rivalNick: 'Luis' } });
        syncFromProps({ received: [{ invitationId: 9, fromNick: 'Ana', expiresAt: new Date(Date.now() + 120000).toISOString() }], sent: null });
        await running.vm.$nextTick();
        expect(running.find('[data-testid=invitation]').exists()).toBe(false);

        const over = finishedFriend('win');
        await over.vm.$nextTick();
        expect(over.find('[data-testid=invitation]').exists()).toBe(true);
        resetInvitations();
    });
});
