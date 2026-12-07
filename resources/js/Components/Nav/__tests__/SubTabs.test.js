// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {}, url: '/coleccion' }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({
        props: ['href'],
        setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()),
    }),
}));

import SubTabs from '../SubTabs.vue';

const urls = { 'collection.index': '/coleccion', 'catalog.index': '/catalogo', 'decks.index': '/mazos' };

beforeEach(() => {
    globalThis.route = (name) => urls[name];
});

describe('CAP20-F02 pestañas internas de Colección', () => {
    it('CAP20_F02_AC02 Colección muestra las tres pestañas y marca la activa', () => {
        const wrapper = mount(SubTabs, { props: { active: 'catalog' }, global: { mocks: { route: globalThis.route } } });
        const tabs = wrapper.findAll('[data-testid^=subtab-]');

        expect(tabs.map((t) => t.text())).toEqual(['Mis cartas', 'Catálogo', 'Mis mazos']);
        expect(tabs.map((t) => t.attributes('href'))).toEqual(['/coleccion', '/catalogo', '/mazos']);
        expect(tabs.map((t) => t.attributes('aria-current'))).toEqual([undefined, 'page', undefined]);
    });
});
