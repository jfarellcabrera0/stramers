// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const post = vi.fn();
vi.mock('@inertiajs/vue3', () => ({ router: { post: (...a) => post(...a) } }));

import CosmeticGrid from '../CosmeticGrid.vue';

const items = [
    { slug: 'reverso-nocturno', kind: 'card_back', name: 'Reverso nocturno', price: 400, unlockLevel: null, state: 'buyable' },
    { slug: 'reverso-clasico', kind: 'card_back', name: 'Reverso clásico', price: null, unlockLevel: 12, state: 'locked' },
    { slug: 'marco-dorado', kind: 'frame', name: 'Marco dorado', price: 400, unlockLevel: null, state: 'owned' },
    { slug: 'avatar-llamas', kind: 'avatar', name: 'Avatar llamas', price: 250, unlockLevel: null, state: 'equipped' },
    { slug: 'avatar-estrella', kind: 'avatar', name: 'Avatar estrella', price: 600, unlockLevel: null, state: 'too_expensive' },
];
const mountGrid = () => mount(CosmeticGrid, { props: { items }, global: { mocks: { route: (n, s) => `/${n}/${s}` } } });

beforeEach(() => {
    post.mockClear();
    globalThis.route = (n, s) => `/${n}/${s}`;
});

describe('CosmeticGrid (v0.6/46)', () => {
    it('V06_46 muestra el estado de cada cosmético', () => {
        const w = mountGrid();
        expect(w.get('[data-testid=cosmetic-reverso-nocturno] [data-testid=buy]').text()).toContain('400');
        expect(w.get('[data-testid=cosmetic-reverso-clasico]').text()).toContain('Nivel 12');
        expect(w.get('[data-testid=cosmetic-marco-dorado] [data-testid=equip]').exists()).toBe(true);
        expect(w.get('[data-testid=cosmetic-avatar-llamas]').text()).toContain('Equipado');
        expect(w.get('[data-testid=cosmetic-avatar-estrella] [data-testid=state]').attributes('disabled')).toBeDefined();
        expect(w.get('[data-testid=equipped]').text()).toContain('Avatar llamas');
    });

    it('V06_46 las pestañas filtran por tipo', async () => {
        const w = mountGrid();
        await w.get('[data-testid=tab-avatar]').trigger('click');
        expect(w.findAll('[data-testid^=cosmetic-]')).toHaveLength(2);
    });

    it('V06_46 comprar y equipar envían la petición al servidor sin precio', async () => {
        const w = mountGrid();
        await w.get('[data-testid=cosmetic-reverso-nocturno] [data-testid=buy]').trigger('click');
        expect(post).toHaveBeenCalledWith('/shop.cosmetics.buy/reverso-nocturno', {}, expect.anything());
        await w.get('[data-testid=cosmetic-marco-dorado] [data-testid=equip]').trigger('click');
        expect(post).toHaveBeenCalledWith('/shop.cosmetics.equip/marco-dorado', {}, expect.anything());
    });
});
