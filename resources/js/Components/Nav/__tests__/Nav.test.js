// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {}, url: '/menu' }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({
        props: ['href', 'method', 'as'],
        setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()),
    }),
}));

import { activeTab, TABS } from '../tabs.js';
import TabBar from '../TabBar.vue';
import TopBar from '../TopBar.vue';

const urls = { menu: '/menu', 'collection.index': '/coleccion', 'shop.index': '/tienda', 'decks.index': '/mazos', 'settings.index': '/ajustes' };
const fakeRoute = (name) => urls[name] ?? `/${name}`;

beforeEach(() => {
    globalThis.route = fakeRoute;
});

describe('CAP20-F02 barra inferior', () => {
    it('GAP094_TAB_AC01 la barra tiene Sobres, Colección, Mazos y Ajustes', () => {
        const wrapper = mount(TabBar, { props: { url: '/menu' }, global: { mocks: { route: fakeRoute } } });

        expect(wrapper.findAll('[data-testid^=tab-]').map((t) => t.text())).toEqual(['Sobres', 'Colección', 'Mazos', 'Ajustes']);
        expect(TABS).toHaveLength(4);
    });

    it.each([
        ['/tienda', 'packs'],
        ['/tienda?x=1', 'packs'],
        ['/coleccion', 'collection'],
        ['/catalogo', 'collection'],
        ['/mazos', 'decks'],
        ['/mazos/3/editar', 'decks'],
        ['/ajustes', 'settings'],
        ['/mas', 'settings'],
        ['/amigos', 'settings'],
        ['/mensajes/ana', 'settings'],
        ['/logros', 'settings'],
        ['/jugadores/ana', 'settings'],
        ['/user/profile', 'settings'],
        ['/admin/cartas', 'settings'],
    ])('CAP20_F02_AC01 la pestaña activa sale de la ruta: %s -> %s', (url, key) => {
        expect(activeTab(url)).toBe(key);
    });

    it('CAP20_F02_AC01 no confunde prefijos parecidos', () => {
        expect(activeTab('/tiendas-falsas')).toBe('settings');
    });

    it('CAP20_F02_AC01 solo la pestaña activa está resaltada, marcada con aria-current', () => {
        const wrapper = mount(TabBar, { props: { url: '/tienda' }, global: { mocks: { route: fakeRoute } } });
        const active = wrapper.findAll('[aria-current=page]');

        expect(active).toHaveLength(1);
        expect(active[0].attributes('data-testid')).toBe('tab-packs');
        expect(active[0].classes()).toContain('bg-panel-2');
        expect(wrapper.get('[data-testid=tab-settings]').classes()).not.toContain('bg-panel-2');
    });

    it('CAP20_F02_AC01 cada pestaña mide al menos 44 px y la barra respeta la zona segura', () => {
        const wrapper = mount(TabBar, { props: { url: '/menu' }, global: { mocks: { route: fakeRoute } } });

        for (const tab of wrapper.findAll('[data-testid^=tab-]')) {
            expect(tab.classes()).toContain('min-h-[64px]');
            expect(tab.classes()).toContain('min-w-[88px]');
        }
        expect(wrapper.get('nav').classes()).toContain('safe-bottom');
        expect(readFileSync(resolve(__dirname, '../../../../css/app.css'), 'utf8')).toMatch(/\.safe-bottom\s*\{[^}]*env\(safe-area-inset-bottom\)/);
        expect(wrapper.get('nav').classes()).toContain('fixed');
    });
});

describe('CAP20-F03 cabecera común', () => {
    const bell = { props: ['unread'], template: '<span data-testid="bell">{{ unread }}</span>' };
    const mountTop = (props = {}) => mount(TopBar, { props: { title: 'Tienda', coins: 120, unread: 3, ...props }, global: { mocks: { route: fakeRoute }, stubs: { Bell: bell } } });

    it('CAP20_F03_AC01 muestra el título, el saldo de monedas y la campana con su contador', () => {
        const wrapper = mountTop();

        expect(wrapper.get('[data-testid=top-title]').text()).toBe('Tienda');
        expect(wrapper.get('[data-testid=top-coins]').text()).toContain('120');
        expect(wrapper.get('[data-testid=bell]').text()).toBe('3');
        expect(wrapper.get('header').classes()).toContain('fixed');
    });

    it('GAP094_TAB_AC01 el logo lleva al menú', () => {
        globalThis.route = fakeRoute;
        const wrapper = mountTop();

        expect(wrapper.get('[data-testid=top-logo]').attributes('href')).toBe('/menu');
    });

    it('CAP20_F03_AC01 el título no es un h1 (el contenido de la página lleva el suyo)', () => {
        expect(mountTop().find('h1').exists()).toBe(false);
    });

    it('CAP20_F02_AC01 cabecera y barra quedan por debajo de la hoja de carta (z-20 frente a z-30)', () => {
        const sheet = readFileSync(resolve(__dirname, '../../Card/CardSheet.vue'), 'utf8');
        const sheetZ = Number(sheet.match(/\bz-(\d+)\b/)[1]);
        const bar = mount(TabBar, { props: { url: '/menu' }, global: { mocks: { route: fakeRoute } } }).get('nav');
        const top = mountTop().get('header');

        for (const el of [bar, top]) {
            const z = Number(el.classes().find((c) => /^z-\d+$/.test(c)).slice(2));
            expect(z).toBeLessThan(sheetZ);
        }
    });

    it('CAP20_F03_AC01 las pantallas de primer nivel no tienen «Atrás»', () => {
        expect(mountTop().find('[data-testid=top-back]').exists()).toBe(false);
    });

    it('CAP20_F03_AC01 las de segundo nivel tienen «Atrás» que lleva a su pantalla de origen', () => {
        const back = mountTop({ title: 'Editar mazo', back: '/mazos' }).get('[data-testid=top-back]');

        expect(back.text()).toContain('Atrás');
        expect(back.attributes('href')).toBe('/mazos');
        expect(back.classes()).toContain('min-h-[44px]');
    });

    it('CAP20_F03_AC01 el saldo es un número aunque llegue vacío', () => {
        expect(mountTop({ coins: null }).get('[data-testid=top-coins]').text()).toContain('0');
    });
});
