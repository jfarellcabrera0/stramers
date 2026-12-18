// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { coins: 42, notifications: { unread: 2 } }, url: '/tienda' }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import AppShell from '../AppShell.vue';

globalThis.route = (name) => `/${name}`;

describe('AppShell', () => {
    const mountShell = (props = {}) =>
        mount(AppShell, {
            props: { title: 'Tienda', ...props },
            slots: { default: '<p data-testid="content">hola</p>' },
            global: { mocks: { route: (n) => `/${n}` }, stubs: { Bell: { props: ['unread'], template: '<span data-testid="bell">{{ unread }}</span>' }, InvitationNotice: true } },
        });

    it('CAP20_F03_AC01 toma el saldo y el contador de los datos compartidos de la página', () => {
        const wrapper = mountShell();

        expect(wrapper.get('[data-testid=top-coins]').text()).toContain('42');
        expect(wrapper.get('[data-testid=bell]').text()).toBe('2');
        expect(wrapper.get('[data-testid=top-title]').text()).toBe('Tienda');
    });

    it('CAP20_F02_AC01 pinta la barra con la pestaña de la ruta activa y deja el contenido entre cabecera y barra', () => {
        const wrapper = mountShell();

        expect(wrapper.get('nav.fixed.bottom-0 [aria-current=page]').attributes('data-testid')).toBe('tab-shop');
        expect(wrapper.get('[data-testid=content]').text()).toBe('hola');
    });

    it('CAP23_F01_AC01 el cielo va siempre y la ciudad solo si la pantalla la pide', () => {
        expect(mountShell().find('[data-testid=night-star]').exists()).toBe(true);
        expect(mountShell().find('[data-testid=night-city]').exists()).toBe(false);
        expect(mountShell({ city: true }).find('[data-testid=night-city]').exists()).toBe(true);
    });

    it('CAP20_F03_AC01 «Atrás» solo aparece si la pantalla declara a dónde vuelve', () => {
        expect(mountShell().find('[data-testid=top-back]').exists()).toBe(false);
        expect(mountShell({ back: '/amigos' }).get('[data-testid=top-back]').attributes('href')).toBe('/amigos');
    });

    it('CAP23_LATERAL barra lateral con JUGAR, las 5 secciones, el saldo y Ajustes, y la activa resaltada; sin barra inferior en escritorio', () => {
        const wrapper = mountShell();
        const side = wrapper.get('[data-testid=sidebar]');

        expect(side.classes()).toContain('lg:flex');
        expect(wrapper.get('nav.fixed.bottom-0').classes()).toContain('lg:hidden');
        expect(['home', 'collection', 'shop', 'friends', 'profile'].map((k) => side.get(`[data-testid=side-${k}]`).text())).toEqual(['Inicio', 'Colección', 'Tienda', 'Amigos', 'Perfil']);
        expect(side.get('[data-testid=side-coins]').text()).toContain('42');
        expect(side.get('[data-testid=side-settings]').text()).toBe('Ajustes');
        expect(side.get('[aria-current=page]').attributes('data-testid')).toBe('side-shop');
    });

    it('CAP23_MOVIL_IGUAL por debajo de 1024 px la lateral está oculta y la barra inferior de 5 pestañas sigue ahí', () => {
        const wrapper = mountShell();

        expect(wrapper.get('[data-testid=sidebar]').classes()).toContain('hidden');
        expect(wrapper.findAll('[data-testid^=tab-]')).toHaveLength(5);
        expect(wrapper.get('[data-testid=content-area]').classes()).toContain('max-w-xl');
    });

    it('CAP23_JUGAR lleva a empezar la partida con el mazo seleccionado, igual que Inicio', () => {
        const play = mountShell().get('[data-testid=side-play]');

        expect(play.text()).toBe('Jugar');
        expect(play.attributes('href')).toBe('/match.store');
    });
});

describe('AppShell sin barra superior (v0.6/49)', () => {
    it('CAP23_Inicio: con topbar=false no hay barra superior y el contenido sube', () => {
        const w = mount(AppShell, { props: { title: 'Inicio', topbar: false }, slots: { default: '<p>x</p>' }, global: { mocks: { route: (n) => `/${n}` }, stubs: { InvitationNotice: true, Bell: true } } });
        expect(w.find('[data-testid=top-title]').exists()).toBe(false);
        expect(w.get('[data-testid=content-area]').classes().join(' ')).not.toContain('pt-[calc(72px');
    });
});
