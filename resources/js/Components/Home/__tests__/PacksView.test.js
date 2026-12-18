// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PacksView from '../PacksView.vue';
import { BASE_EXPANSION, validateExpansion } from '@/data/expansions/index.js';

const packs = [{ id: 1, name: 'Sobre A', type: 'basico' }];
const proxima = { ...BASE_EXPANSION, id: 'prueba', numero: 5, estado: 'proximamente' };
const items = (w) => w.findAll('[data-testid=packs-carousel] > li');

describe('PacksView hueco Próximamente (v0.6/19)', () => {
    it('GAP094_PROX_AC01 una expansión próxima cierra el carrusel', () => {
        const w = mount(PacksView, { props: { packs, upcoming: [proxima] } });
        const last = items(w).at(-1);

        expect(items(w)).toHaveLength(2);
        expect(last.text()).toContain('PRÓXIMAMENTE');
        expect(last.text()).toContain('GRATIS PARA TODOS');
        expect(last.text()).toContain('Nº 5');
    });

    it('GAP094_PROX_AC02 No se abre: sin botón y tocarlo no emite ni cambia la selección', async () => {
        const w = mount(PacksView, { props: { packs, upcoming: [proxima] } });
        const last = items(w).at(-1);

        expect(last.find('button').exists()).toBe(false);
        await last.trigger('click');
        await last.get('[data-testid=pack-sleeve]').trigger('click');
        expect(w.emitted('open')).toBeUndefined();
        expect(w.get('[data-testid=carousel-pack-1]').attributes('aria-pressed')).toBe('true');
    });

    it('GAP094_PROX_AC03 Sin anuncio: el carrusel es el de hoy', () => {
        const w = mount(PacksView, { props: { packs } });

        expect(items(w)).toHaveLength(1);
        expect(w.find('[data-upcoming]').exists()).toBe(false);
    });

    it('GAP094_PROX_AC05 el campo estado solo admite «proximamente»', () => {
        expect(validateExpansion(proxima)).toEqual([]);
        expect(validateExpansion({ ...proxima, estado: 'x' })).toHaveLength(1);
        expect(validateExpansion(BASE_EXPANSION)).toEqual([]);
    });
});

describe('PacksView sobres por expansión (v0.6/52)', () => {
    const multi = [
        { id: 1, name: 'A', type: 'normal', expansion: 'directo' },
        { id: 2, name: 'B', type: 'normal', expansion: 'maraton' },
        { id: 3, name: 'C', type: 'normal', expansion: 'glitch' },
    ];

    it('CAP23 Aspecto: cada expansión se dibuja con sus colores y patrón; NUEVO solo en la nueva', () => {
        const w = mount(PacksView, { props: { packs: multi } });
        const sleeves = w.findAll('[data-testid=pack-sleeve]');
        const looks = sleeves.map((s) => `${s.attributes('style')}|${s.attributes('data-pattern')}`);

        expect(new Set(looks).size).toBe(3);
        expect(w.findAll('[data-testid=pack-new]')).toHaveLength(1);
        expect(sleeves[2].find('[data-testid=pack-new]').exists()).toBe(true);
    });

    it('CAP23 Carrusel: elegir un vecino cambia la expansión y ABRIR SOBRE abre la mostrada; hay un punto por sobre', async () => {
        const w = mount(PacksView, { props: { packs: multi } });

        expect(w.findAll('[data-testid=packs-dots] li')).toHaveLength(3);
        await w.get('[data-testid=carousel-pack-2]').trigger('click');
        expect(w.findAll('[data-testid=packs-dots] li')[1].attributes('data-active')).toBe('true');
        await w.get('[data-testid=open-pack]').trigger('click');
        expect(w.emitted('open')[0][0].id).toBe(2);
    });

    it('CAP23 Sin datos: un sobre sin expansión usa la base', () => {
        const w = mount(PacksView, { props: { packs } });
        expect(w.get('[data-testid=pack-sleeve]').attributes('data-expansion')).toBe('directo');
    });
});
