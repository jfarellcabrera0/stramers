// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

// happy-dom no trae canvas: el sprite de respaldo solo necesita un contexto que acepte los trazos.
HTMLCanvasElement.prototype.getContext = () => ({ fillStyle: '', fillRect() {} });
HTMLCanvasElement.prototype.toDataURL = () => 'data:image/png;base64,AAAA';

const post = vi.fn();
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { errors: {} } }),
    router: { post: (...a) => post(...a) },
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

globalThis.route = (n, a) => `/${n}/${a ?? ''}`;

import Index from '../Index.vue';

const card = (slug, rarity, cost, owned) => ({ slug, name: `Carta ${slug}`, category: 'meme', rarity, cost, atk: 1, hp: 1, text: `Texto ${slug}`, owned });
const cards = [
    card('a', 'comun', 1, true),
    card('b', 'comun', 2, false),
    card('c', 'rara', 3, true),
    card('d', 'legendaria', 7, false),
];
const deck = { id: 1, name: 'Mi mazo', slugs: ['a'] };

const mountIndex = (props = {}) =>
    mount(Index, {
        props: { cards, owned: 2, total: 4, deck, ...props },
        global: {
            mocks: { route: (n, a) => `/${n}/${a ?? ''}` },
            stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }), SubTabs: true },
        },
    });

describe('Collection/Index', () => {
    it('CAP23_GAP095 Progreso: recuento total y el de cada expansión', () => {
        const w = mountIndex();
        expect(w.get('[data-testid=counter]').text()).toBe('2/4');
        expect(w.get('[data-testid=expansion-count]').text()).toBe('2/4');
        expect(w.get('[role=progressbar]').attributes('aria-valuenow')).toBe('2');
    });

    it('CAP23_GAP095 Filtros: filtrar por rareza deja solo esa rareza', async () => {
        const w = mountIndex();
        await w.get('[data-testid=filter-rarity]').setValue('comun');
        expect(w.findAll('[data-testid=grid] button').map((b) => b.find('[data-slug]').attributes('data-slug'))).toEqual(['a', 'b']);
        await w.get('[data-testid=filter-cost]').setValue('2');
        expect(w.findAll('[data-testid=grid] button')).toHaveLength(1);
        await w.get('[data-testid=filter-rarity]').setValue('');
        await w.get('[data-testid=filter-cost]').setValue('');
        await w.get('[data-testid=search]').setValue('carta c');
        expect(w.findAll('[data-testid=grid] button')).toHaveLength(1);
    });

    it('CAP23_GAP095 Siluetas: las que no tiene son silueta y no se pueden añadir', async () => {
        const w = mountIndex();
        expect(w.findAll('[data-testid=silhouette]')).toHaveLength(2);
        await w.get('[data-owned=false]').trigger('click');
        const add = w.get('[data-testid=add-to-deck]');
        expect(add.attributes('disabled')).toBeDefined();
        await add.trigger('click');
        expect(post).not.toHaveBeenCalled();
    });

    it('CAP23_GAP095 Añadir: la ficha añade la carta al mazo seleccionado', async () => {
        const w = mountIndex();
        await w.get('[data-slug=c]').trigger('click');
        expect(w.get('[data-testid=detail]').text()).toContain('Texto c');
        await w.get('[data-testid=add-to-deck]').trigger('click');
        expect(post).toHaveBeenCalledWith('/collection.add-to-deck/c', {}, expect.anything());
    });

    it('CAP23_GAP095 Añadir: sin mazo seleccionado o si ya está, no se puede', async () => {
        const w = mountIndex({ deck: null });
        await w.get('[data-slug=c]').trigger('click');
        expect(w.get('[data-testid=add-to-deck]').attributes('disabled')).toBeDefined();
        const w2 = mountIndex();
        await w2.get('[data-slug=a]').trigger('click');
        expect(w2.get('[data-testid=add-to-deck]').attributes('disabled')).toBeDefined();
    });

    it('CAP23_GAP095 Alineación y silueta: la silueta no deja ver la rareza y ocupa la celda como una carta', () => {
        const w = mountIndex();
        expect(w.get('[data-testid=grid]').classes()).toEqual(expect.arrayContaining(['grid-cols-3', 'lg:grid-cols-5', 'items-stretch']));
        const locked = w.get('[data-owned=false] .pcard');
        expect(locked.classes()).toContain('fluid');
        expect(locked.classes().some((c) => c.startsWith('rar-'))).toBe(false);
        expect(w.get('[data-owned=true] .pcard').classes()).toContain('fluid');
    });

    it('CAP23_GAP095 Copias: el contador ×n se muestra sobre la carta', () => {
        const w = mountIndex({ cards: [{ ...cards[0], copies: 2 }] });
        expect(w.get('[data-testid=copies]').text()).toBe('×2');
    });

    it('V06_39 la rejilla empieza por las cartas que tiene y las que faltan van detrás', () => {
        const w = mountIndex({ cards: [card('x', 'comun', 1, false), card('y', 'comun', 1, false), card('z', 'rara', 2, true)] });
        const owned = w.findAll('[data-testid=grid] button').map((b) => b.attributes('data-owned'));
        expect(owned).toEqual(['true', 'false', 'false']);
    });

    it('V06_39 el progreso no muestra expansiones sin cartas', () => {
        const w = mountIndex();
        const ids = w.findAll('[data-testid=progress] li').map((li) => li.attributes('data-expansion'));
        expect(ids).toEqual(['directo']);
    });

    it('la ficha fija en escritorio queda bajo la barra superior, no detrás', () => {
        const html = mountIndex().html();
        expect(html).toContain('lg:top-[84px]');
        expect(html).not.toContain('lg:top-4');
    });
});
