// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {} }),
    router: { post: vi.fn(), delete: vi.fn() },
    useForm: (data) => reactive({ ...data, errors: {}, processing: false, post: vi.fn(), reset: vi.fn() }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Index from '../Index.vue';

describe('Friends/Index', () => {
    it('CAP18_F01_AC01 «Retar» envía POST a la ruta de invitar del amigo, sin datos del cliente', async () => {
        const { router } = await import('@inertiajs/vue3');
        globalThis.route = (n, a) => `/${n}/${a ?? ''}`;
        const w = mount(Index, {
            props: { friends: [{ id: 1, nick: 'luis99' }], pending: [] },
            global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });

        await w.get('[data-testid=invite]').trigger('click');

        expect(router.post).toHaveBeenCalledWith('/friends.invite/luis99', {}, expect.anything());
    });

    it('CAP15_F01_AC01 cada amigo enlaza a su perfil público por nick', () => {
        const w = mount(Index, {
            props: { friends: [{ id: 1, nick: 'luis99' }], pending: [] },
            global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });

        expect(w.get('[data-testid=profile]').attributes('href')).toBe('/players.show/luis99');
    });

    describe('estado en línea (GAP-095)', () => {
        const mountWith = (friends) =>
            mount(Index, {
                props: { friends, pending: [] },
                global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
            });

        it('CAP23_GAP095 agrupa en línea y desconectados, con su cuenta, y dice qué hace cada uno', () => {
            const ago = new Date(Date.now() - 2 * 3600 * 1000).toISOString();
            const w = mountWith([
                { id: 1, nick: 'noctaluna', status: 'menu', turn: null, lastSeenAt: null },
                { id: 2, nick: 'pixelbro', status: 'playing', turn: 6, lastSeenAt: null },
                { id: 3, nick: 'retrobyte', status: 'offline', turn: null, lastSeenAt: ago },
            ]);

            const titles = w.findAll('[data-testid=group-title]').map((t) => t.text());
            expect(titles).toEqual(['En línea · 2', 'Desconectados · 1']);
            const text = w.findAll('[data-testid=friend-activity]').map((t) => t.text());
            expect(text).toEqual(['En el menú', 'Jugando · turno 6', 'Hace 2 h']);
        });

        it('CAP23_GAP095 no pinta un grupo vacío', () => {
            const w = mountWith([{ id: 1, nick: 'noctaluna', status: 'menu', turn: null, lastSeenAt: null }]);

            expect(w.findAll('[data-testid=group-title]').map((t) => t.text())).toEqual(['En línea · 1']);
        });
    });

    it('CAP09_F01_AC12 muestra el código de amigo propio', () => {
        const w = mount(Index, {
            props: { friends: [], pending: [], friendCode: 'ST-AB12' },
            global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });

        expect(w.get('[data-testid=own-code]').text()).toBe('ST-AB12');
    });

    it('CAP09_F01_AC11 el formulario ofrece un campo de código además del nick', () => {
        const w = mount(Index, {
            props: { friends: [], pending: [] },
            global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });

        expect(w.find('[data-testid=friend-code]').exists()).toBe(true);
        expect(w.find('[data-testid=friend-nick]').exists()).toBe(true);
    });
});
