// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import Shop from '../Index.vue';

vi.mock('@inertiajs/vue3', () => ({ Link: { props: ['href'], render() { return null; } }, router: { reload: vi.fn(), post: vi.fn() }, usePage: () => ({ props: {} }) }));

const slot = { setup: (_, { slots }) => () => h('div', slots.default?.()) };
const item = (slug, kind, over = {}) => ({ slug, kind, name: slug, price: 400, state: 'buy', ...over });
const cosmetics = [
    item('reverso-nocturno', 'card_back'),
    item('reverso-glitch', 'card_back', { price: 600 }),
    item('reverso-clasico', 'card_back', { price: null, unlockLevel: 12, state: 'locked' }),
    item('marco-dorado', 'frame'),
];
const mountShop = () =>
    mount(Shop, {
        props: { coins: 2000, packs: [{ type: 'normal', name: 'Normal', price: 1000, missing: 0, rarities: ['comun'] }], cosmetics },
        global: { stubs: { AppShell: slot }, mocks: { route: (name) => `/${name}` } },
    });

describe('Tienda (v0.6/51)', () => {
    it('V06_51 las cinco pestañas caben: cada botón va en su caja y la fila puede partirse', () => {
        const w = mountShop();
        const list = w.get('[data-testid=tabs]');
        expect(list.classes()).toContain('flex-wrap');
        for (const key of ['featured', 'card_back', 'frame', 'avatar', 'packs']) {
            expect(w.get(`[data-testid=tab-${key}]`).element.parentElement.classList).toContain('shrink-0');
        }
    });

    it('V06_51 el destacado es el reverso de la expansión nueva, con su dibujo', () => {
        const w = mountShop();
        const featured = w.get('[data-testid=featured]');
        expect(featured.text()).toContain('reverso-glitch');
        expect(featured.get('[data-testid=preview]').attributes('data-kind')).toBe('card_back');
        expect(w.get('[data-testid=featured-expansion]').text()).toContain('04');
    });

    it('V06_51 la pestaña Sobres sigue permitiendo comprar sobres', async () => {
        const w = mountShop();
        await w.get('[data-testid=tab-packs]').trigger('click');
        expect(w.get('[data-testid=pack-normal] [data-testid=buy]').exists()).toBe(true);
    });

    it('V06_51 el sobre de la pestaña Sobres se reduce en su caja, no en el propio sobre (su hover no lo agranda)', async () => {
        const w = mountShop();
        await w.get('[data-testid=tab-packs]').trigger('click');
        const box = w.get('[data-testid=pack-normal] [data-testid=pack-scale]');
        expect(box.classes()).toContain('scale-50');
        expect(box.get('.pack-sleeve').classes()).not.toContain('scale-50');
    });
});
