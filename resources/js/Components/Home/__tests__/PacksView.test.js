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
