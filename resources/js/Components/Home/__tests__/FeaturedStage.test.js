// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import FeaturedStage from '../FeaturedStage.vue';
import directo from '@/data/expansions/directo.js';

const featured = { expansion: directo, pack: { id: 1, type: 'normal', name: 'Normal' }, count: 2 };

describe('FeaturedStage (v0.6/49)', () => {
    it('V06_49 en móvil el sobre se ve reducido (168×241) para que JUGAR no lo tape; en escritorio, a tamaño completo', () => {
        const frame = mount(FeaturedStage, { props: { featured, latest: directo } }).get('[data-testid=featured-pack-frame]');
        expect(frame.classes()).toEqual(expect.arrayContaining(['h-[241px]', 'w-[168px]', 'lg:w-auto']));
    });

    it('V06_49 el sobre de Directo usa los colores turquesa del diseño', () => {
        expect(directo.colores.at(-1)).toBe('#3fd3c6');
    });

    it('V06_49 tocar el sobre lo abre', async () => {
        const w = mount(FeaturedStage, { props: { featured, latest: directo } });
        await w.get('[data-testid=featured-pack]').trigger('click');
        expect(w.emitted('open')[0]).toEqual([featured.pack]);
    });
});
