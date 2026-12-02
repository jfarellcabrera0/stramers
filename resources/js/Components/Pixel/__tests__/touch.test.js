// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Chip from '../Chip.vue';
import PixelButton from '../PixelButton.vue';

// La CI no tiene navegador (OQ-032): se comprueban las clases que fijan la zona de toque de 44 px.
const has44 = (el) => el.classes().includes('min-h-[44px]') && el.classes().includes('min-w-[44px]');

describe('zona de toque de 44 px', () => {
    it('CAP21_F01_AC02 PixelButton como botón mide al menos 44 px', () => {
        expect(has44(mount(PixelButton, { slots: { default: 'Jugar' } }))).toBe(true);
    });

    it('CAP21_F01_AC02 PixelButton como enlace mide al menos 44 px', () => {
        expect(has44(mount(PixelButton, { props: { href: '/menu' }, slots: { default: 'Inicio' } }))).toBe(true);
    });

    it('CAP21_F01_AC02 Chip tocable es un botón de al menos 44 px que crece con relleno', () => {
        const chip = mount(Chip, { props: { tappable: true }, slots: { default: 'Raro' } });

        expect(chip.element.tagName).toBe('BUTTON');
        expect(has44(chip)).toBe(true);
    });

    it('CAP21_F01_AC02 Chip informativo sigue siendo un texto sin zona de toque', () => {
        const chip = mount(Chip, { slots: { default: 'Nv. 3' } });

        expect(chip.element.tagName).toBe('SPAN');
        expect(chip.classes()).not.toContain('min-h-[44px]');
    });

    it('CAP21_F01_AC01 los rótulos Press Start 2P no bajan de 9 px', () => {
        for (const c of [mount(Chip, { slots: { default: 'x' } }), mount(PixelButton)]) {
            const size = c.classes().find((k) => /^text-\[\d+px\]$/.test(k));
            expect(Number(size.match(/\d+/)[0])).toBeGreaterThanOrEqual(9);
        }
    });
});
