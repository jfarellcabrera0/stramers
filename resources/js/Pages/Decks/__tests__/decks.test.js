// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    router: { delete: vi.fn() },
    useForm: (data) => reactive({ ...data, errors: {}, processing: false, post: vi.fn(), put: vi.fn() }),
    usePage: () => ({ props: {} }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Index from '../Index.vue';
import Builder from '../Builder.vue';
import { costCurve } from '@/Components/Decks/curve.js';

const Shell = defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) });
const stubs = { AppShell: Shell, SubTabs: true, CardSheet: true, Card: true };

beforeEach(() => {
    globalThis.route = (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`);
    window.matchMedia = () => ({ matches: false });
});

const cards = Array.from({ length: 24 }, (_, i) => ({
    id: i + 1, name: `Carta ${i + 1}`, cost: (i % 5) + 1, rarity: 'comun', category: 'streamer', is_token: false,
}));

describe('Lista de mazos (v0.6/31)', () => {
    it('CAP23_F01_AC01 Lista: mazo activo marcado y progreso de cada mazo', () => {
        const decks = [{ id: 1, name: 'A', cards_count: 20 }, { id: 2, name: 'B', cards_count: 5 }];
        const w = mount(Index, { props: { decks, selectedDeck: 2 }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        const rows = w.findAll('[data-deck]');

        expect(rows).toHaveLength(2);
        expect(rows[0].find('[data-testid=selected]').exists()).toBe(false);
        expect(rows[1].find('[data-testid=selected]').exists()).toBe(true);
        expect(rows[0].find('[data-testid=deck-icon]').exists()).toBe(true);
        expect(rows[1].get('[data-testid=deck-progress]').attributes('aria-valuenow')).toBe('5');
        expect(rows[1].get('[data-testid=deck-progress]').attributes('aria-valuemax')).toBe('20');
        expect(rows[1].get('[data-testid=deck-progress-bar]').attributes('style')).toContain('25%');
        expect(w.get('[data-testid=new-deck]').text()).toContain('NUEVO MAZO');
    });

    it('CAP23_F01_AC01 Lista: «20/20 cartas», ACTIVO y sin «Volver al menú» (v0.6/40)', () => {
        const decks = [{ id: 1, name: 'A', cards_count: 20 }];
        const w = mount(Index, { props: { decks, selectedDeck: 1 }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        expect(w.get('[data-testid=deck-count]').text()).toBe('20/20 cartas');
        expect(w.get('[data-testid=selected]').text()).toBe('ACTIVO');
        expect(w.text()).not.toContain('Volver al menú');
    });
});

describe('Constructor (v0.6/31)', () => {
    it('CAP23_F02_AC01 Curva: tocar una barra filtra la lista por ese coste', async () => {
        const w = mount(Builder, { props: { cards, deck: { id: 1, name: 'M', cards: cards.slice(0, 10).map((c) => c.id) } }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        expect(w.findAll('[data-testid=deck-row]')).toHaveLength(10);

        await w.get('[data-testid=curve-bar-2]').trigger('click');
        const rows = w.findAll('[data-testid=deck-row]');
        expect(rows).toHaveLength(2);
        expect(rows.every((r) => r.attributes('data-cost') === '2')).toBe(true);

        await w.get('[data-testid=curve-bar-2]').trigger('click');
        expect(w.findAll('[data-testid=deck-row]')).toHaveLength(10);
    });

    it('CAP23_F02_AC01 Constructor: fila compacta, AÑADIR CARTAS abre la colección y GUARDAR MAZO está debajo (v0.6/40)', async () => {
        const w = mount(Builder, { props: { cards, deck: { id: 1, name: 'M', cards: [1] } }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        const row = w.get('[data-testid=deck-row]');
        expect(row.get('[data-testid=row-cost]').text()).toBe('1');
        expect(row.get('[data-testid=row-rarity]').exists()).toBe(true);
        expect(row.get('[data-testid=row-count]').text()).toBe('×1');
        expect(w.get('[data-testid=collection]').classes()).toContain('hidden');
        await w.get('[data-testid=add-cards]').trigger('click');
        expect(w.get('[data-testid=collection]').classes()).not.toContain('hidden');
        expect(w.get('[data-testid=add-cards]').text()).toContain('Faltan 19');
        expect(w.get('[data-testid=save]').text()).toBe('GUARDAR MAZO');
    });

    it('CAP23_F02_AC01 la curva cuenta cartas por coste', () => {
        expect(costCurve([{ cost: 1 }, { cost: 1 }, { cost: 9 }])).toEqual([
            { cost: 1, count: 2 }, { cost: 2, count: 0 }, { cost: 3, count: 0 }, { cost: 4, count: 0 },
            { cost: 5, count: 0 }, { cost: 6, count: 0 }, { cost: 7, count: 1 },
        ]);
    });

    it('CAP23_F02_AC02 Quitar: deslizar enseña QUITAR y solo se quita al tocarlo', async () => {
        const w = mount(Builder, { props: { cards, deck: { id: 1, name: 'M', cards: [1, 2, 3] } }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        const row = w.findAll('[data-testid=deck-row]')[0];

        expect(row.find('[data-testid=remove]').exists()).toBe(false);
        await row.trigger('pointerdown', { clientX: 200 });
        await row.trigger('pointerup', { clientX: 100 });
        expect(w.findAll('[data-testid=deck-row]')).toHaveLength(3);
        expect(w.get('[data-testid=counter]').text()).toBe('3/20');

        await w.get('[data-testid=remove]').trigger('click');
        expect(w.findAll('[data-testid=deck-row]')).toHaveLength(2);
        expect(w.get('[data-testid=counter]').text()).toBe('2/20');
    });

    it('CAP23_F02_AC03 Reglas iguales: 20 cartas para guardar y nunca más de 20', async () => {
        const w = mount(Builder, { props: { cards }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        const buttons = w.findAll('[data-testid=collection] button');
        for (const b of buttons) await b.trigger('click');

        expect(w.get('[data-testid=counter]').text()).toBe('20/20');
        expect(w.get('[data-testid=save]').attributes('disabled')).toBeUndefined();
        await w.get('[data-testid=collection] button:last-child').trigger('click');
        expect(w.get('[data-testid=counter]').text()).toBe('20/20');
    });

    it('CAP23_F02_AC03 sin 20 cartas no se puede guardar', () => {
        const w = mount(Builder, { props: { cards }, global: { stubs, mocks: { route: (n, p) => (p === undefined ? `/${n}` : `/${n}/${p}`) } } });
        expect(w.get('[data-testid=save]').attributes('disabled')).toBeDefined();
    });
});

describe('Copias por carta (v0.6/43)', () => {
    const withCopies = cards.map((c) => ({ ...c, copies: c.id === 1 ? 2 : 1, max_copies: c.id === 1 ? 2 : 1 }));
    const mountBuilder = (deck) => mount(Builder, { props: { cards: withCopies, deck }, global: { stubs, mocks: { route: (n) => `/${n}` } } });

    it('GAP095_AC01 una carta con 2 copias entra dos veces y una con 1 solo una', async () => {
        const w = mountBuilder({ id: 1, name: 'M', cards: [] });
        const buttons = w.findAll('[data-testid=collection] button');

        await buttons[0].trigger('click');
        await buttons[0].trigger('click');
        expect(w.get('[data-testid=counter]').text()).toBe('2/20');
        expect(buttons[0].get('[data-testid=copies]').text()).toBe('2/2');

        await buttons[1].trigger('click');
        expect(w.get('[data-testid=counter]').text()).toBe('3/20');
        expect(buttons[1].find('[data-testid=copies]').exists()).toBe(false);
    });

    it('GAP095_AC01 con todas las copias puestas, tocar la carta quita una', async () => {
        const w = mountBuilder({ id: 1, name: 'M', cards: [1, 1] });
        await w.findAll('[data-testid=collection] button')[0].trigger('click');
        expect(w.get('[data-testid=counter]').text()).toBe('1/20');
    });
});
