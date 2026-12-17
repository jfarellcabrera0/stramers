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

        expect(wrapper.get('[aria-current=page]').attributes('data-testid')).toBe('tab-packs');
        expect(wrapper.get('[data-testid=content]').text()).toBe('hola');
    });

    it('CAP20_F03_AC01 «Atrás» solo aparece si la pantalla declara a dónde vuelve', () => {
        expect(mountShell().find('[data-testid=top-back]').exists()).toBe(false);
        expect(mountShell({ back: '/amigos' }).get('[data-testid=top-back]').attributes('href')).toBe('/amigos');
    });
});
