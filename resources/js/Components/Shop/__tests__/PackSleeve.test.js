// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PackSleeve from '../PackSleeve.vue';
import { BASE_EXPANSION, validateExpansion } from '@/data/expansions/index.js';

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
    it('CAP23 Emblema: el sobre Directo pinta el monitor a color en pixel art y ocupa más de la mitad del medallón', () => {
        const w = mount(PackSleeve);
        const svg = w.get('[data-testid=pack-emblem]');
        const fills = new Set(svg.findAll('rect').map((r) => r.attributes('fill')));

        expect(svg.attributes('data-kind')).toBe('grid');
        expect(svg.attributes('viewBox')).toBe('0 0 24 24');
        expect(fills.size).toBeGreaterThanOrEqual(4);
        expect(svg.find('path').exists()).toBe(false);

        const src = import.meta.glob('../PackSleeve.vue', { query: '?raw', import: 'default', eager: true });
        const css = Object.values(src)[0];
        const medal = Number(css.match(/\.medal \{[^}]*width: (\d+)px/)[1]);
        expect(Number(svg.attributes('width'))).toBeGreaterThanOrEqual(medal / 2);
    });

    it('CAP23 Manifiesto: una expansión con emblema de una sola tinta sigue funcionando', () => {
        const e = { ...BASE_EXPANSION, emblema: 'M2 3h20v14H2z' };
        const w = mount(PackSleeve, { props: { expansion: e } });

        expect(validateExpansion(e)).toEqual([]);
        expect(w.get('[data-testid=pack-emblem] path').attributes('d')).toBe('M2 3h20v14H2z');
    });

    it('CAP23 Manifiesto: el emblema también admite una imagen', () => {
        const e = { ...BASE_EXPANSION, emblema: { imagen: '/img/e.png' } };
        const w = mount(PackSleeve, { props: { expansion: e } });

        expect(validateExpansion(e)).toEqual([]);
        expect(w.get('img[data-testid=pack-emblem]').attributes('src')).toBe('/img/e.png');
    });

    it('CAP23 Aspecto: bordes dentados y degradado con líneas de escaneo', () => {
        const src = import.meta.glob('../PackSleeve.vue', { query: '?raw', import: 'default', eager: true });
        const css = Object.values(src)[0];

        expect(css).toMatch(/\.staple \{[^}]*mask: repeating-linear-gradient/);
        expect(css).toMatch(/\.body \{[^}]*repeating-linear-gradient\(0deg[^}]*linear-gradient\(160deg/);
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
