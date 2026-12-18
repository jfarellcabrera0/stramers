// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';
import { readFileSync } from 'node:fs';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {} }),
    router: { post: vi.fn(), delete: vi.fn(), reload: vi.fn() },
    useForm: (data) => reactive({ ...data, errors: {}, processing: false, post: vi.fn(), reset: vi.fn() }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Index from '../Index.vue';
import Conversation from '../../Messages/Conversation.vue';

const route = (n, a) => `/${n}/${a ?? ''}`;
const shell = { AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) };
const friends = [
    { id: 1, nick: 'noctaluna', status: 'menu', turn: null, lastSeenAt: null },
    { id: 2, nick: 'retrobyte', status: 'offline', turn: null, lastSeenAt: null },
];

describe('Amigos sigue la maqueta (v0.6/57)', () => {
    it('GAP096 en escritorio la conversación muestra lista, chat y ficha a la vez', () => {
        const w = mount(Conversation, { props: { friend: { nick: 'noctaluna' }, friends, messages: [] }, global: { mocks: { route }, stubs: shell } });

        expect(w.find('[data-testid=friends-column]').exists()).toBe(true);
        expect(w.find('[data-testid=conversation-column]').exists()).toBe(true);
        expect(w.find('[data-testid=sheet-column]').exists()).toBe(true);
        // En móvil solo el chat: lista y ficha llevan `hidden lg:block`.
        expect(w.get('[data-testid=friends-column]').classes()).toEqual(expect.arrayContaining(['hidden', 'lg:block']));
        expect(w.get('[data-testid=sheet-column]').classes()).toEqual(expect.arrayContaining(['hidden', 'lg:block']));
        expect(w.get('[data-testid=conversation-column]').classes()).not.toContain('hidden');
    });

    it('GAP096 la lista de amigos enlaza a cada conversación', () => {
        const w = mount(Index, { props: { friends, pending: [] }, global: { mocks: { route }, stubs: shell } });
        expect(w.findAll('[data-testid=friend-row]')).toHaveLength(2);
        expect(w.get('[data-testid=sheet-nick]').text()).toBe('noctaluna');
    });

    it('GAP096 ningún botón de Amigos ni de Mensajes usa bg-live ni rojos', () => {
        for (const f of ['Pages/Friends/Index.vue', 'Pages/Messages/Conversation.vue', 'Components/Social/FriendList.vue', 'Components/Social/FriendSheet.vue']) {
            const src = readFileSync(`resources/js/${f}`, "utf8");
            expect(src, f).not.toMatch(/bg-live|#f07a6a|bg-red|border-red/);
        }
    });
});
