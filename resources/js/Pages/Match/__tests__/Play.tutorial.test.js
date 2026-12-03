// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch } from '../../../Game/engine/__tests__/helpers.js';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));
vi.mock('@/Game/ui/sound.js', () => {
    const sound = { on: false, play: () => {}, toggle: () => (sound.on = !sound.on) };

    return { sound };
});

function mountPlay(tutorial) {
    const state = newMatch(9);
    giveTurn(state, 0);
    const props = { matchId: 1, seq: 0, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0), tutorial };

    return mount(Play, { props, attachTo: document.body });
}

describe('pantalla del tutorial', () => {
    it('CAP22_F01_AC02 con el tutorial en curso muestra el aviso del paso y «Siguiente» solo en los informativos', async () => {
        const wrapper = mountPlay({ step: 0, total: 5, done: false });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="coach-bubble"]').text()).toContain('bits');
        expect(wrapper.find('[data-testid="coach-next"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Tutorial');

        await wrapper.find('[data-testid="coach-next"]').trigger('click');
        expect(wrapper.find('[data-testid="coach-bubble"]').text()).toContain('Streamer');
        expect(wrapper.find('[data-testid="coach-next"]').exists()).toBe(false); // el paso de acción no se salta con «Siguiente»
        wrapper.unmount();
    });

    it('CAP22_F01_AC07 al terminar el tutorial se ofrece volver al inicio, sin resultado ni recompensas', async () => {
        const wrapper = mountPlay({ step: 5, total: 5, done: true });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="tutorial-done"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(false);
        expect(wrapper.text()).not.toMatch(/monedas|XP|logro/i);
        wrapper.unmount();
    });

    it('una partida normal no muestra avisos', async () => {
        const wrapper = mountPlay(null);
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(false);
        wrapper.unmount();
    });
});
