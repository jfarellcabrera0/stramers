// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import FeaturedStage from '../FeaturedStage.vue';
import directo from '@/data/expansions/directo.js';
import glitch from '@/data/expansions/glitch.js';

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

    it('V06_55 panel con sobre: Expansión NN · gratis, nombre y ABRIR AHORA', async () => {
        const w = mount(FeaturedStage, { props: { featured, latest: directo } });
        expect(w.get('[data-testid=featured-kicker]').text()).toBe('Expansión 01 · gratis');
        await w.get('[data-testid=featured-open]').trigger('click');
        expect(w.emitted('open')[0]).toEqual([featured.pack]);
    });

    it('V06_55 panel sin sobre: anuncia la última expansión real, sin botón', () => {
        const w = mount(FeaturedStage, { props: { featured: null, latest: directo } });
        expect(w.get('[data-testid=featured-card]').text()).toContain('DIRECTO');
        expect(w.find('[data-testid=featured-announcement]').exists()).toBe(true);
        expect(w.find('[data-testid=featured-open]').exists()).toBe(false);
    });

    it('V06_55 el destacado y la fila llevan un sobre por expansión con su contador', () => {
        const other = { expansion: glitch, pack: { id: 2, type: 'normal', name: 'Normal' }, count: 3 };
        const w = mount(FeaturedStage, { props: { featured, latest: directo, others: [other] } });
        expect(w.get('[data-testid=featured-count]').text()).toBe('×2');
        expect(w.get('[data-testid=other-pack-glitch]').text()).toContain('×3');
    });

    it('V06_55 el emblema de Glitch es el rayo, no tres barras', () => {
        expect(glitch.emblema).toBe('M14 2L5 13h6l-2 9 10-12h-6z');
    });

    it('V06_55 el foco pinta un degradado real: sin modificadores de opacidad sobre neon, que Tailwind no genera', () => {
        const w = mount(FeaturedStage, { props: { featured, latest: directo } });
        const cls = w.get('[data-testid=featured-light]').attributes('class');
        expect(cls).not.toMatch(/(from|to|via)-neon\//);
        expect(cls).toContain('linear-gradient');
    });

    it('V06_55 «No tienes sobres sin abrir» lleva fondo sólido y texto claro: se lee sobre el foco', () => {
        const w = mount(FeaturedStage, { props: { featured: null, latest: directo } });
        const cls = w.get('[data-testid=featured-none]').classes();
        expect(cls).toContain('bg-ink');
        expect(cls).toContain('text-text');
        expect(cls.some((c) => /\/\d+$/.test(c))).toBe(false);
    });
});
