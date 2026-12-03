// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch, setBoard, setHand } from '../../../Game/engine/__tests__/helpers.js';
import { router } from '@inertiajs/vue3';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));
// happy-dom no trae AudioContext: un sonido de mentira que solo guarda si está activado.
vi.mock('@/Game/ui/sound.js', () => {
    const sound = { on: false, play: () => {}, toggle: () => (sound.on = !sound.on) };

    return { sound };
});

function mountPlay({ over = false, friend = false } = {}) {
    const state = newMatch(9);
    giveTurn(state, 0);
    if (over) state.over = 'win';
    const props = { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0), friend, rivalNick: 'Luis' };

    return mount(Play, { props });
}

describe('cabecera de la partida', () => {
    beforeEach(() => router.visit.mockClear());

    it('CAP21_F02_AC01 la cabecera solo tiene «Salir» y el sonido como icono, sin «Nueva»', () => {
        const wrapper = mountPlay();
        const buttons = wrapper.get('header.top').findAll('button');

        expect(buttons.map((b) => b.attributes('data-testid'))).toEqual(['exit', 'sound']);
        expect(buttons[0].text()).toBe('Salir');
        expect(buttons[1].text()).toBe('');
        expect(buttons[1].attributes('aria-label')).toBe('Sonido');
        expect(buttons[1].find('[data-icon]').exists()).toBe(true);
        expect(wrapper.find('[data-testid=new-game]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Nueva');
        expect(wrapper.text()).not.toContain('Sonido:');
    });

    it('CAP21_F02_AC01 con la partida en curso «Salir» pide confirmación y solo sale al confirmar', async () => {
        const wrapper = mountPlay();

        await wrapper.get('[data-testid=exit]').trigger('click');
        expect(router.visit).not.toHaveBeenCalled();
        expect(wrapper.find('[data-testid=exit-confirm]').exists()).toBe(true);

        await wrapper.get('[data-testid=exit-stay]').trigger('click');
        expect(wrapper.find('[data-testid=exit-confirm]').exists()).toBe(false);
        expect(router.visit).not.toHaveBeenCalled();

        await wrapper.get('[data-testid=exit]').trigger('click');
        await wrapper.get('[data-testid=exit-ok]').trigger('click');
        expect(router.visit).toHaveBeenCalledWith('/menu');
    });

    it('CAP21_F02_AC01 con la partida terminada «Salir» sale sin confirmar', async () => {
        const wrapper = mountPlay({ over: true });

        await wrapper.get('[data-testid=exit]').trigger('click');

        expect(wrapper.find('[data-testid=exit-confirm]').exists()).toBe(false);
        expect(router.visit).toHaveBeenCalledWith('/menu');
    });

    it('CAP21_F02_AC01 «Salir» no llama al servidor: la partida queda en curso', async () => {
        window.axios = { post: vi.fn(), get: vi.fn() };
        router.post.mockClear();
        const wrapper = mountPlay();

        await wrapper.get('[data-testid=exit]').trigger('click');
        await wrapper.get('[data-testid=exit-ok]').trigger('click');

        expect(router.post).not.toHaveBeenCalled();
        expect(window.axios.post).not.toHaveBeenCalled();
        expect(window.axios.get).not.toHaveBeenCalled();
    });

    it('CAP21_F02_AC01 si la partida termina con la confirmación abierta, el aviso desaparece', async () => {
        const over = newMatch(9);
        giveTurn(over, 0);
        over.over = 'win';
        window.axios = { post: vi.fn().mockResolvedValue({ data: { seq: 4, events: [], view: viewFor(over, 0), legalActions: [], over: 'win' } }), get: vi.fn() };
        const wrapper = mountPlay();

        await wrapper.get('[data-testid=exit]').trigger('click');
        expect(wrapper.find('[data-testid=exit-confirm]').exists()).toBe(true);

        await wrapper.get('[data-testid=end-turn]').trigger('click');
        await flushPromises();

        expect(wrapper.find('[data-testid=end-title]').exists()).toBe(true);
        expect(wrapper.find('[data-testid=exit-confirm]').exists()).toBe(false);
    });

    it('CAP21_F02_AC01 el icono del botón de sonido cambia al alternar el sonido', async () => {
        const wrapper = mountPlay();
        const icon = () => wrapper.get('[data-testid=sound] [data-icon]').attributes('data-icon');
        const before = icon();

        await wrapper.get('[data-testid=sound]').trigger('click');

        expect(icon()).not.toBe(before);
        expect([before, icon()].sort()).toEqual(['mute', 'sound']);
    });

    it('CAP21_F02_AC02 solo se resalta la carta que se puede pagar y el creador listo; la pista es corta', () => {
        const state = newMatch(9);
        setHand(state, 0, ['streamer', 'jagger']); // cuesta 1 y cuesta 10
        const [, sleeper] = setBoard(state, 0, ['streamer', 'hottub']);
        sleeper.asleep = true; // acaba de entrar: no puede atacar
        setBoard(state, 1, ['streamer']);
        giveTurn(state, 0, 1);
        const wrapper = mount(Play, {
            props: { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0) },
        });
        const hand = wrapper.findAll('[data-testid=hand] [data-hand]');

        expect(hand).toHaveLength(2);
        expect(hand[0].classes()).toContain('playable');
        expect(hand[1].classes()).not.toContain('playable');
        expect(hand[1].classes()).toContain('unplayable');
        expect(wrapper.findAll('[data-unit].ready')).toHaveLength(1);
        expect(wrapper.get(`[data-unit="${sleeper.uid}"]`).classes()).not.toContain('ready');
        expect(wrapper.get('[data-testid=hint]').text().split(/\s+/).length).toBeLessThanOrEqual(8);
    });
});
