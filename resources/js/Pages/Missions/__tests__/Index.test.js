// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

const post = vi.fn();
vi.mock('@inertiajs/vue3', () => ({
    router: { post: (...a) => post(...a) },
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Missions from '../Index.vue';

const Shell = defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) });
const route = (name, param) => (param === undefined ? `/${name}` : `/${name}/${param}`);

const mission = (over) => ({ key: 'play_3', title: 'Juega 3 partidas', progress: 1, target: 3, reward: { coins: 50, pack: null }, claimed: false, claimable: false, ...over });
const mountPage = (missions) =>
    mount(Missions, { props: { missions, resets: {} }, global: { mocks: { route }, stubs: { AppShell: Shell } } });

describe('GAP095 Misiones', () => {
    beforeEach(() => {
        post.mockClear();
        globalThis.route = route;
    });

    it('GAP095_MISIONES_AC01 muestra diarias y semanal con progreso y recompensa', () => {
        const w = mountPage({
            daily: [mission(), mission({ key: 'win_1', title: 'Gana una partida', progress: 0, target: 1, reward: { coins: 0, pack: 'normal' } })],
            weekly: [mission({ key: 'days_5', title: 'Juega 5 días', progress: 2, target: 5, reward: { coins: 200, pack: 'normal' } })],
        });

        expect(w.find('[data-testid=missions-daily]').findAll('li')).toHaveLength(2);
        expect(w.find('[data-testid=mission-play_3] [data-testid=progress]').text()).toBe('1/3');
        expect(w.find('[data-testid=mission-play_3] [data-testid=reward]').text()).toBe('+50 monedas');
        expect(w.find('[data-testid=mission-win_1] [data-testid=reward]').text()).toBe('1 sobre Normal');
        expect(w.find('[data-testid=mission-days_5] [data-testid=reward]').text()).toBe('+200 monedas y 1 sobre Normal');
    });

    it('GAP095_MISIONES_AC05 RECOGER solo está activo si la misión está completa y envía la petición', async () => {
        const w = mountPage({ daily: [mission({ progress: 3, claimable: true }), mission({ key: 'win_1', claimable: false })], weekly: [] });

        expect(w.find('[data-testid=mission-win_1] [data-testid=claim]').attributes('disabled')).toBeDefined();
        const button = w.find('[data-testid=mission-play_3] [data-testid=claim]');
        expect(button.attributes('disabled')).toBeUndefined();
        await button.trigger('click');
        expect(post).toHaveBeenCalledWith('/missions.claim/play_3', {}, expect.anything());
    });

    it('GAP095_MISIONES_AC06 una misión recogida muestra «Recogida» y no el botón', () => {
        const w = mountPage({ daily: [mission({ progress: 3, claimed: true })], weekly: [] });

        expect(w.find('[data-testid=claimed]').exists()).toBe(true);
        expect(w.find('[data-testid=claim]').exists()).toBe(false);
    });

    it('v0.6/54 estados: incompleta, completa y recogida', () => {
        const w = mountPage({
            daily: [mission(), mission({ key: 'b', progress: 3, claimable: true }), mission({ key: 'c', progress: 3, claimed: true })],
            weekly: [],
        });
        const state = (k) => w.find(`[data-testid=mission-${k}] [data-state]`).attributes('data-state');
        expect(state('play_3')).toBe('incomplete');
        expect(state('b')).toBe('complete');
        expect(state('c')).toBe('claimed');
    });

    it('v0.6/54 maqueta: título a todo el ancho limitado a dos líneas y botón fuera del progreso', () => {
        const w = mountPage({ daily: [mission({ claimable: true, progress: 3 })], weekly: [] });
        const title = w.find('[data-testid=title]');
        expect(title.classes()).toContain('line-clamp-2');
        expect(title.classes()).toContain('w-full');
        const claim = w.find('[data-testid=claim]');
        expect(claim.element.parentElement.classList).toContain('shrink-0');
        expect(claim.element.parentElement.className).toMatch(/w-\[\d+px\]/);
        expect(w.find('[data-testid=progress]').element.parentElement.contains(claim.element)).toBe(false);
        expect(w.find('[data-testid=reward-icon]').exists()).toBe(true);
    });

    it('v0.6/54 RECOGER va en lima solo si la misión está completa; si no, apagado', () => {
        const w = mountPage({ daily: [mission(), mission({ key: 'b', progress: 3, claimable: true })], weekly: [] });
        const btn = (k) => w.find(`[data-testid=mission-${k}] [data-testid=claim]`);
        expect(btn('play_3').classes()).not.toContain('bg-action');
        expect(btn('play_3').attributes('disabled')).toBeDefined();
        expect(btn('b').classes()).toContain('bg-action');
    });
});
