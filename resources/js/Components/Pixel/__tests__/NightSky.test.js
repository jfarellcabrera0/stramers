// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import NightSky from '../NightSky.vue';

describe('NightSky', () => {
    it('CAP23_F01_AC01 lleva estrellas y, solo si se pide, la ciudad', () => {
        const sky = mount(NightSky);
        expect(sky.findAll('[data-testid=night-star]').length).toBeGreaterThan(10);
        expect(sky.find('[data-testid=night-city]').exists()).toBe(false);
        expect(mount(NightSky, { props: { city: true } }).find('[data-testid=night-city]').exists()).toBe(true);
    });

    it('CAP23_F01_AC02 queda detrás, sin recibir toques y oculto a lectores', () => {
        const el = mount(NightSky).get('[data-testid=night-sky]');
        expect(el.attributes('aria-hidden')).toBe('true');
        const src = readFileSync('resources/js/Components/Pixel/NightSky.vue', 'utf8');
        expect(src).toMatch(/pointer-events: none/);
        expect(src).toMatch(/z-index: 0/);
    });

    it('CAP23_F01_AC03 sin movimiento no parpadea (media query y Reducir movimiento)', () => {
        const src = readFileSync('resources/js/Components/Pixel/NightSky.vue', 'utf8');
        expect(src).toMatch(/prefers-reduced-motion: reduce\)[^}]*\{[^}]*animation: none/);
        expect(src).toMatch(/comfort-reduce-motion[^{]*\{ animation: none/);
    });
});
