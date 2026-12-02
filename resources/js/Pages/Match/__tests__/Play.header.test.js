// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch } from '../../../Game/engine/__tests__/helpers.js';
import { router } from '@inertiajs/vue3';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));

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

    it('CAP21_F02_AC02 en tu turno las cartas jugables y la pista quedan resaltadas', () => {
        const wrapper = mountPlay();
        const hint = wrapper.get('[data-testid=hint]').text();

        expect(hint.split(/\s+/).length).toBeLessThanOrEqual(8);
        expect(wrapper.findAll('[data-testid=hand] .playable').length).toBeGreaterThan(0);
    });
});
