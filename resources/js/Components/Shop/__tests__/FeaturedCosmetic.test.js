// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const post = vi.fn();
vi.mock('@inertiajs/vue3', () => ({ router: { post: (...a) => post(...a) } }));

import FeaturedCosmetic, { remainingLabel } from '../FeaturedCosmetic.vue';

const item = { slug: 'reverso-glitch', kind: 'card_back', name: 'Reverso glitch', price: 600, unlockLevel: null, state: 'buyable' };
const now = new Date('2026-12-18T10:00:00Z');
const mountIt = (props = {}) => mount(FeaturedCosmetic, { props: { item, now, ...props } });

beforeEach(() => {
    post.mockClear();
    globalThis.route = (n, s) => `/${n}/${s}`;
});

describe('FeaturedCosmetic (v0.6/51)', () => {
    it('CAP23 V06_51 muestra nombre, cinta NUEVO, reloj y precio', () => {
        const w = mountIt({ endsAt: '2026-12-21T15:00:00Z' });
        expect(w.text()).toContain('Reverso glitch');
        expect(w.get('[data-testid=featured-new]').text()).toBe('NUEVO');
        expect(w.get('[data-testid=featured-clock]').text()).toBe('Quedan 3 d 5 h');
        expect(w.get('[data-testid=buy]').text()).toMatch(/600/);
    });

    it('CAP23 V06_51 sin fecha de fin no hay reloj', () => {
        expect(mountIt().find('[data-testid=featured-clock]').exists()).toBe(false);
    });

    it('CAP23 V06_51 fecha pasada: sin reloj y formato Quedan N d N h', () => {
        expect(remainingLabel('2026-12-01T00:00:00Z', now)).toBeNull();
        expect(remainingLabel(null, now)).toBeNull();
        expect(remainingLabel('2026-12-18T11:00:00Z', now)).toBe('Quedan 0 d 1 h');
    });

    it('CAP23 V06_51 comprar envía la petición', async () => {
        await mountIt().get('[data-testid=buy]').trigger('click');
        expect(post).toHaveBeenCalledWith('/shop.cosmetics.buy/reverso-glitch', {}, expect.anything());
    });
});
