// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

let pageProps;

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: pageProps }),
    Head: defineComponent({ setup: () => () => null }),
    // El enlace deja visible a dónde va y con qué datos, que es lo que comprueba el test.
    Link: defineComponent({
        props: ['href', 'method', 'data', 'as'],
        setup: (p, { slots, attrs }) => () => h('a', { href: p.href, 'data-method': p.method, 'data-send': JSON.stringify(p.data ?? {}), ...attrs }, slots.default?.()),
    }),
}));

import Menu from '../Menu.vue';

// `route()` sin argumentos devuelve el objeto del router (Ziggy), con `has`.
const fakeRoute = (name, param) => (name === undefined ? { has: () => true } : param === undefined ? `/${name}` : `/${name}/${param}`);

const Stub = (tag = 'div') => defineComponent({ setup: (_, { slots }) => () => h(tag, slots.default?.()) });

const mountMenu = (extra = {}) => {
    pageProps = {
        auth: { user: { nick: 'ana', is_admin: false } },
        coins: 0,
        selectedDeck: 'Mi mazo',
        currentMatch: null,
        record: { wins: 0, losses: 0 },
        suggestedDifficulty: 'normal',
        recordByDifficulty: { easy: { wins: 2, losses: 1 }, normal: { wins: 0, losses: 0 }, hard: { wins: 0, losses: 0 } },
        ...extra,
    };

    return mount(Menu, {
        global: {
            mocks: { route: fakeRoute },
            stubs: { GameLayout: Stub(), Bell: true },
        },
    });
};

describe('Menu: dificultad', () => {
    beforeEach(() => {
        globalThis.route = fakeRoute;
    });

    it('CAP12_F01_AC01 muestra Fácil, Normal y Difícil y marca la propuesta', () => {
        const wrapper = mountMenu({ suggestedDifficulty: 'hard' });

        expect(['easy', 'normal', 'hard'].map((k) => wrapper.get(`[data-testid=difficulty-${k}]`).text())).toEqual(['Fácil', 'Normal', 'Difícil']);
        expect(['easy', 'normal', 'hard'].map((k) => wrapper.get(`[data-testid=difficulty-${k}]`).attributes('aria-checked'))).toEqual(['false', 'false', 'true']);
    });

    it('CAP12_F01_AC01 «Jugar» envía la dificultad elegida', async () => {
        const wrapper = mountMenu();
        expect(JSON.parse(wrapper.get('[data-testid=entry-play]').attributes('data-send'))).toEqual({ difficulty: 'normal' });

        await wrapper.get('[data-testid=difficulty-easy]').trigger('click');

        expect(JSON.parse(wrapper.get('[data-testid=entry-play]').attributes('data-send'))).toEqual({ difficulty: 'easy' });
        expect(wrapper.get('[data-testid=entry-play]').attributes('data-method')).toBe('post');
    });

    it('CAP12_F01_AC04 muestra las victorias y derrotas por dificultad', () => {
        expect(mountMenu().get('[data-testid=record-by-difficulty]').text()).toContain('Fácil V 2 · D 1');
    });

    it('CAP13_F01_AC02 muestra el nivel y una barra de 10 segmentos', () => {
        const wrapper = mountMenu({ progress: { level: 2, xp: 150, into: 50, needed: 200, ratio: 0.25, max: false } });

        expect(wrapper.get('[data-testid=level-chip]').text()).toBe('Nv. 2');
        expect(wrapper.findAll('[data-testid=xp-bar] [data-filled]')).toHaveLength(10);
        expect(wrapper.findAll('[data-testid=xp-bar] [data-filled=true]')).toHaveLength(2);
        expect(wrapper.get('[data-testid=xp-text]').text()).toBe('50 / 200 XP');
    });

    it('CAP13_F01_AC02 en el nivel máximo la barra está llena', () => {
        const wrapper = mountMenu({ progress: { level: 50, xp: 99999, into: 5000, needed: 5000, ratio: 1, max: true } });

        expect(wrapper.findAll('[data-testid=xp-bar] [data-filled=true]')).toHaveLength(10);
        expect(wrapper.get('[data-testid=xp-text]').text()).toBe('Nivel máximo');
    });

    it('CAP15_F01_AC01 «Mi perfil» enlaza al perfil público con el nick propio', () => {
        expect(mountMenu().get('[data-testid=entry-my-profile]').attributes('href')).toBe('/players.show/ana');
    });
});
