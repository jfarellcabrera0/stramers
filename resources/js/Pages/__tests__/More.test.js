// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

let pageProps;

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: pageProps }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({
        props: ['href', 'method', 'as'],
        setup: (p, { slots, attrs }) => () => h('a', { href: p.href, 'data-method': p.method, ...attrs }, slots.default?.()),
    }),
}));

// Doble de test: el audio real (AudioContext) no existe en happy-dom; queda pendiente de integración.
vi.mock('@/Game/ui/sound.js', () => {
    const sound = { on: false, toggle: () => (sound.on = !sound.on) };

    return { sound };
});

import More from '../More.vue';

const Shell = defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) });

// `route()` sin argumentos devuelve el objeto del router; sin ruta `tutorial` hasta v0.4/07 (GAP-071).
const makeRoute = (hasTutorial) => (name, param) =>
    name === undefined ? { has: (n) => hasTutorial || n !== 'tutorial' } : param === undefined ? `/${name}` : `/${name}/${param}`;

const mountMore = ({ isAdmin = false, hasTutorial = false } = {}) => {
    pageProps = { auth: { user: { nick: 'ana', is_admin: isAdmin } } };
    globalThis.route = makeRoute(hasTutorial);

    return mount(More, { global: { mocks: { route: globalThis.route }, stubs: { AppShell: Shell } } });
};

const labels = (wrapper) => wrapper.findAll('[data-testid^=more-]').map((e) => e.text());

describe('CAP20-F02 «Más»', () => {
    beforeEach(() => localStorage.clear());

    it('CAP20_F02_AC03 Más muestra sus accesos y Administrar cartas solo a administradores', () => {
        expect(labels(mountMore())).toEqual(['Logros', 'Mi perfil', 'Cuenta', 'Sonido', 'Cerrar sesión']);
        expect(labels(mountMore({ isAdmin: true }))).toEqual(['Logros', 'Mi perfil', 'Cuenta', 'Sonido', 'Administrar cartas', 'Cerrar sesión']);
    });

    it('CAP20_F02_AC03 Tutorial aparece solo cuando existe su ruta', () => {
        expect(labels(mountMore())).not.toContain('Tutorial');
        expect(labels(mountMore({ hasTutorial: true }))).toEqual(['Logros', 'Mi perfil', 'Cuenta', 'Sonido', 'Tutorial', 'Cerrar sesión']);
    });

    it('CAP20_F02_AC03 Sonido alterna el interruptor y Cerrar sesión es un POST', async () => {
        const wrapper = mountMore();
        const sound = wrapper.get('[data-testid=more-sound]');

        expect(sound.attributes('aria-pressed')).toBe('false');
        await sound.trigger('click');
        expect(sound.attributes('aria-pressed')).toBe('true');
        expect(wrapper.get('[data-testid=more-logout]').attributes('data-method')).toBe('post');
    });
});
