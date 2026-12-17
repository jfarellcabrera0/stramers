// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PackSleeve from '../PackSleeve.vue';
import { BASE_EXPANSION } from '@/data/expansions/index.js';

describe('PackSleeve (v0.6/04)', () => {
    it('Datos: usa colores, emblema, patrón y partículas del archivo', () => {
        const e = { ...BASE_EXPANSION, id: 'x', patron: 'glitch', particulas: 'brasas', colores: ['#111111', '#222222', '#333333'], emblema: 'M0 0h24v24z' };
        const w = mount(PackSleeve, { props: { expansion: e } });
        const root = w.get('[data-testid=pack-sleeve]');

        expect(root.classes()).toContain('patron-glitch');
        expect(root.classes()).toContain('part-brasas');
        expect(root.attributes('style')).toContain('--c2: #222222');
        expect(w.get('[data-testid=pack-emblem] path').attributes('d')).toBe('M0 0h24v24z');
        expect(w.get('[data-testid=pack-name]').text()).toBe(e.nombre);
    });

    it('Datos: el pie dice «5 CARTAS» con el color de la mejor rareza', () => {
        const w = mount(PackSleeve, { props: { rarity: 'legendaria' } });

        expect(w.get('[data-testid=pack-foot]').text()).toBe('5 CARTAS');
        expect(w.get('[data-testid=pack-sleeve]').attributes('style')).toContain('--rar: #f5a742');
    });

    it('Estados: la etiqueta NUEVO es opcional', () => {
        expect(mount(PackSleeve).find('[data-testid=pack-new]').exists()).toBe(false);
        expect(mount(PackSleeve, { props: { isNew: true } }).get('[data-testid=pack-new]').text()).toBe('NUEVO');
    });

    it('Estados: hover escala 1,07 e inclina 2,5°, pulsado aplasta a 0,97 en 80 ms, reposo flota y respeta reduced-motion', () => {
        const src = import.meta.glob('../PackSleeve.vue', { query: '?raw', import: 'default', eager: true });
        const css = Object.values(src)[0];

        expect(css).toMatch(/:hover[^}]*scale\(1\.07\) rotate\(2\.5deg\)/);
        expect(css).toMatch(/:active[^}]*scale\(0\.97\)[^}]*80ms/);
        expect(css).toMatch(/animation: float 3s/);
        expect(css).toMatch(/prefers-reduced-motion: reduce[^}]*\{[^}]*animation: none/);
    });
});

describe('PackSleeve como el diseño (v0.6/24)', () => {
    it('CAP23 Emblema: el sobre Directo dibuja el monitor, no un círculo', () => {
        const w = mount(PackSleeve);
        const d = w.get('[data-testid=pack-emblem] path').attributes('d');

        expect(d).toBe('M2 3h20v14H2z M4 5v10h16V5z M10 8h4v4h-4z M10 17h4v3h-4z M7 20h10v2H7z');
        expect(d).not.toMatch(/[aA]/); // sin arcos: nada de círculos
    });

    it('CAP23 Aspecto: 240×344, grapado arriba y abajo, contorno de 3 px, medallón octogonal y pie', () => {
        const src = import.meta.glob('../PackSleeve.vue', { query: '?raw', import: 'default', eager: true });
        const css = Object.values(src)[0];
        const w = mount(PackSleeve);

        expect(css).toMatch(/width: 240px/);
        expect(css).toMatch(/height: 344px/);
        expect(css).toMatch(/border: 3px solid var\(--acento\)/);
        expect(css).toMatch(/\.medal \{[^}]*clip-path: polygon/);
        expect(w.findAll('.staple')).toHaveLength(2);
        expect(w.get('.staple.top').exists() && w.get('.staple.bottom').exists()).toBe(true);
        expect(w.get('[data-testid=pack-foot]').text()).toBe('5 CARTAS');
    });
});

describe('PackSleeve próximamente (v0.6/19)', () => {
    const e = { ...BASE_EXPANSION, id: 'prueba', numero: 5, estado: 'proximamente' };

    it('GAP094_PROX_AC01 Hueco: número, PRÓXIMAMENTE y GRATIS PARA TODOS, sin partículas', () => {
        const w = mount(PackSleeve, { props: { expansion: e, isNew: true } });

        expect(w.get('[data-testid=pack-sleeve]').attributes('data-upcoming')).toBe('true');
        expect(w.text()).toContain('Nº 5');
        expect(w.get('[data-testid=pack-soon]').text()).toBe('PRÓXIMAMENTE');
        expect(w.get('[data-testid=pack-free]').text()).toBe('GRATIS PARA TODOS');
        expect(w.findAll('.particle')).toHaveLength(0);
        expect(w.find('[data-testid=pack-new]').exists()).toBe(false);
    });

    it('GAP094_PROX_AC04 Movimiento reducido: el hueco no se anima nunca', () => {
        const src = import.meta.glob('../PackSleeve.vue', { query: '?raw', import: 'default', eager: true });
        const css = Object.values(src)[0];

        expect(css).toMatch(/\.pack-sleeve\.upcoming \{[^}]*animation: none/);
        expect(css).toMatch(/\.pack-sleeve\.upcoming \.body \{ animation: none/);
    });
});
