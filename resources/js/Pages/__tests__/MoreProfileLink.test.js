// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { auth: { user: { nick: 'ana', is_admin: false } } } }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({
        props: ['href', 'method'],
        setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()),
    }),
}));

vi.mock('@/Game/ui/sound.js', () => ({ sound: { on: false, toggle: () => false } }));

import More from '../More.vue';

const fakeRoute = (name, param) => (name === undefined ? { has: () => false } : param === undefined ? `/${name}` : `/${name}/${param}`);

describe('Más', () => {
    it('CAP15_F01_AC01 «Mi perfil» enlaza al perfil público con el nick propio', () => {
        globalThis.route = fakeRoute;
        const wrapper = mount(More, {
            global: { mocks: { route: fakeRoute }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });
        expect(wrapper.get('[data-testid=more-my-profile]').attributes('href')).toBe('/players.show/ana');
    });
});
