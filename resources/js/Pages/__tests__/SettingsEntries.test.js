// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

let admin = false;
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { auth: { user: { nick: 'ana', is_admin: admin } } } }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href', 'method'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));
vi.mock('@/composables/useComfort.js', () => ({ comfort: {}, setComfort: () => {}, vibrate: () => {} }));

import Settings from '../Settings/Index.vue';

const fakeRoute = (name, param) => (name === undefined ? { has: () => true } : param === undefined ? `/${name}` : `/${name}/${param}`);
const mountIt = () => {
    globalThis.route = fakeRoute;

    return mount(Settings, { global: { mocks: { route: fakeRoute }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } } });
};

describe('GAP-094 Ajustes agrupa lo de «Más»', () => {
    it('GAP094_TAB_AC01 desde Ajustes se llega a todo lo que colgaba de Más', () => {
        const w = mountIt();
        for (const k of ['friends', 'achievements', 'my-profile', 'account', 'tutorial', 'logout']) {
            expect(w.find(`[data-testid=settings-${k}]`).exists(), k).toBe(true);
        }
        expect(w.find('[data-testid=settings-admin-cards]').exists()).toBe(false);
    });

    it('GAP094_TAB_AC01 el administrador ve «Administrar cartas»', () => {
        admin = true;
        expect(mountIt().find('[data-testid=settings-admin-cards]').exists()).toBe(true);
    });
});
