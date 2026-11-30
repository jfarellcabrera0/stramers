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
    it('CAP15_F01_AC01 cada amigo enlaza a su perfil público por nick', () => {
        const w = mount(Index, {
            props: { friends: [{ id: 1, nick: 'luis99' }], pending: [] },
            global: { mocks: { route: (n, a) => `/${n}/${a ?? ''}` }, stubs: { GameLayout: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } },
        });

        expect(w.get('[data-testid=profile]').attributes('href')).toBe('/players.show/luis99');
    });
});
