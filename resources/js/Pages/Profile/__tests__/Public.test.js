// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {} }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({ props: ['href'], setup: (p, { slots, attrs }) => () => h('a', { href: p.href, ...attrs }, slots.default?.()) }),
}));

import Public from '../Public.vue';

const profile = {
    nick: 'luis99',
    own: false,
    level: 3,
    joined_at: '2026-11-05',
    record: { easy: { wins: 2, losses: 1 }, normal: { wins: 0, losses: 0 }, hard: { wins: 1, losses: 4 } },
    friend_record: { wins: 3, losses: 2 },
    collection: { owned: 12, total: 40 },
    achievements: [{ slug: 'primera_victoria', name: 'Primera <b>victoria</b>', description: 'Gana', icon: 'X', unlocked_at: '2026-11-20T10:00:00+00:00' }],
    unlocked_count: 1,
};

const mountPublic = () =>
    mount(Public, { props: { profile }, global: { mocks: { route: (n) => `/${n}` }, stubs: { GameLayout: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } } });

describe('Profile/Public', () => {
    it('CAP15_F01_AC01 muestra «X de N cartas», V/D de las tres dificultades y la fecha de cada logro', () => {
        const w = mountPublic();

        expect(w.get('[data-testid=nick]').text()).toBe('luis99');
        expect(w.get('[data-testid=collection]').text()).toBe('12 de 40 cartas');
        expect(w.get('[data-testid=record]').text()).toContain('Fácil V 2 · D 1');
        expect(w.get('[data-testid=record]').text()).toContain('Normal V 0 · D 0');
        expect(w.get('[data-testid=record]').text()).toContain('Difícil V 1 · D 4');
        expect(w.get('[data-testid=friend-record]').text()).toBe('Contra amigos V 3 · D 2'); // CAP18_F03_AC02: aparte
        expect(w.get('[data-testid=joined]').text()).toContain('2026');
        expect(w.get('[data-testid=achievement-primera_victoria]').text()).toContain('Desbloqueado el');
    });

    it('CAP15_F01_AC03 escapa los textos: el HTML del nombre no se interpreta', () => {
        const w = mountPublic();

        expect(w.find('[data-testid=achievement-primera_victoria] b').exists()).toBe(false);
        expect(w.get('[data-testid=achievement-primera_victoria]').text()).toContain('<b>victoria</b>');
    });
});
