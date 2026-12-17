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
    level_ratio: 0.5,
    stats: { played: 10, wins: 6, win_rate: 60, streak: 2 },
    favorites: [{ slug: 'a', name: 'A', category: 'meme', rarity: 'comun', cost: 1, atk: 1, hp: 1, text: '' }],
    owned_cards: [],
    badges: [
        { slug: 'primera_victoria', name: 'Primera victoria', icon: 'X', unlocked: true },
        { slug: 'otro', name: 'Otro', icon: 'Y', unlocked: false },
    ],
};

const mountPublic = () =>
    mount(Public, { props: { profile }, global: { mocks: { route: (n) => `/${n}` }, stubs: { Card: defineComponent({ setup: () => () => h('div') }), AppShell: defineComponent({ setup: (_, { slots }) => () => h('div', slots.default?.()) }) } } });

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

    it('CAP23 Cifras: partidas, victorias, porcentaje y racha', () => {
        const w = mountPublic();

        expect(w.get('[data-testid=stat-played]').text()).toBe('10');
        expect(w.get('[data-testid=stat-wins]').text()).toBe('6');
        expect(w.get('[data-testid=stat-rate]').text()).toBe('60%');
        expect(w.get('[data-testid=stat-streak]').text()).toBe('2');
    });

    it('CAP23 Favoritas: se ven las del jugador y quien mira otro perfil no puede editarlas', () => {
        const w = mountPublic();

        expect(w.find('[data-testid=favorite-a]').exists()).toBe(true);
        expect(w.find('[data-testid=edit-favorites]').exists()).toBe(false);
        expect(w.find('[data-testid=edit-profile]').exists()).toBe(false);
    });

    it('CAP23 Insignias: conseguidas en color y pendientes con candado', () => {
        const w = mountPublic();

        expect(w.get('[data-testid=badge-primera_victoria]').attributes('data-unlocked')).toBe('true');
        expect(w.get('[data-testid=badge-otro]').attributes('data-unlocked')).toBe('false');
        expect(w.get('[data-testid=badge-otro]').text()).toContain('🔒');
    });
});
