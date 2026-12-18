// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

let pageProps;

const router = vi.hoisted(() => ({ reload: vi.fn(), visit: vi.fn() }));

vi.mock('@inertiajs/vue3', () => ({
    router,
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
        ...extra,
    };

    return mount(Menu, {
        global: {
            mocks: { route: fakeRoute },
            stubs: { AppShell: Stub() },
        },
    });
};

describe('Inicio', () => {
    beforeEach(() => {
        globalThis.route = fakeRoute;
    });

    it('CAP22_F01_AC01 ofrece «Empezar tutorial» y «Saltar» (POST) encima de «Jugar» solo si el servidor lo ofrece', () => {
        const offered = mountMenu({ tutorialOffer: true });
        const html = offered.html();
        expect(offered.get('[data-testid=tutorial-start]').text()).toBe('Empezar tutorial');
        expect(offered.get('[data-testid=tutorial-start]').attributes('href')).toBe('/tutorial.store');
        expect(offered.get('[data-testid=tutorial-start]').attributes('data-method')).toBe('post');
        expect(offered.get('[data-testid=tutorial-skip-offer]').text()).toBe('Saltar');
        expect(offered.get('[data-testid=tutorial-skip-offer]').attributes('href')).toBe('/tutorial.skip');
        expect(offered.get('[data-testid=tutorial-skip-offer]').attributes('data-method')).toBe('post');
        expect(html.indexOf('tutorial-card')).toBeLessThan(html.indexOf('play-card'));

        expect(mountMenu({ tutorialOffer: false }).find('[data-testid=tutorial-card]').exists()).toBe(false);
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

    it('CAP20_F01_AC01 la tarjeta Jugar tiene dificultad, Jugar y Jugar contra un amigo', () => {
        const wrapper = mountMenu();

        expect(wrapper.get('[data-testid=play-card]').exists()).toBe(true);
        expect(wrapper.findAll('[data-testid^=difficulty-]')).toHaveLength(3);
        expect(wrapper.get('[data-testid=entry-play] [data-testid=action-subtitle]').text()).toBe('Partida rápida');
        expect(wrapper.get('[data-testid=entry-friend]').text()).toBe('Jugar contra un amigo');
        expect(wrapper.get('[data-testid=entry-friend]').attributes('href')).toBe('/friends.index');
    });

    it('CAP20_F01_AC01 el resumen muestra nick, nivel, monedas y mazo seleccionado', () => {
        const wrapper = mountMenu({ coins: 120 });

        expect(wrapper.get('[data-testid=player-name]').text()).toBe('ana');
        expect(wrapper.get('[data-testid=level-chip]').text()).toBe('Nv. 1');
        expect(wrapper.get('[data-testid=coins]').text()).toContain('120');
        expect(wrapper.get('[data-testid=selected-deck]').text()).toBe('Mazo: Mi mazo');
    });

    it('CAP20_F01_AC01 sin mazo seleccionado «Jugar» pide elegir un mazo', () => {
        const wrapper = mountMenu({ selectedDeck: null });

        expect(wrapper.get('[data-testid=play-disabled] [data-testid=action-title]').text()).toBe('Elige un mazo');
        expect(wrapper.find('[data-testid=entry-play]').exists()).toBe(false);
    });

    it('CAP20_F01_AC02 Inicio no muestra las victorias y derrotas por dificultad', () => {
        const wrapper = mountMenu();

        expect(wrapper.find('[data-testid=record-by-difficulty]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Fácil V');
    });

    it('CAP20_F01_AC02 con partida en curso dice Continuar partida', () => {
        const wrapper = mountMenu({ currentMatch: 7 });

        expect(wrapper.get('[data-testid=entry-continue] [data-testid=action-title]').text()).toBe('Continuar partida');
        expect(wrapper.get('[data-testid=entry-continue]').attributes('href')).toBe('/match.show/7');
        expect(wrapper.find('[data-testid=entry-play]').exists()).toBe(false);
    });

    it('CAP08_F02_AC01 el resumen muestra el récord total de victorias y derrotas', () => {
        const wrapper = mountMenu({ record: { wins: 7, losses: 3 } });
        expect(wrapper.get('[data-testid=record]').text()).toBe('V 7 · D 3');
    });
});

describe('Menú nuevo (v0.6/07, GAP-090)', () => {
    const unopened = (n) => ({ count: n, byType: { normal: n }, packs: Array.from({ length: n }, (_, i) => ({ id: 10 + i, type: 'normal', name: 'Normal' })) });
    const stubs = {
        AppShell: Stub(),
        PackReveal: defineComponent({
            props: ['pack', 'cards', 'canOpenAnother', 'remaining'],
            emits: ['again', 'collection', 'close'],
            setup: (p, { emit }) => () => h('div', { 'data-testid': 'reveal', 'data-remaining': p.remaining, 'data-another': String(!!p.canOpenAnother) }, [
                p.pack,
                h('button', { 'data-testid': 'again', onClick: () => emit('again') }),
                h('button', { 'data-testid': 'collection', onClick: () => emit('collection') }),
            ]),
        }),
    };
    const mountWith = (extra) => {
        mountMenu(extra);
        return mount(Menu, { global: { mocks: { route: fakeRoute }, stubs } });
    };

    it('Contador: con N sobres sin abrir, SOBRES muestra N', () => {
        expect(mountWith({ unopenedPacks: unopened(3) }).get('[data-testid=unopened-count]').text()).toBe('3');
    });

    it('Contador: con 0 sobres no hay contador ni sobre destacado', () => {
        const w = mountWith({ unopenedPacks: unopened(0) });
        expect(w.find('[data-testid=unopened-count]').exists()).toBe(false);
        expect(w.find('[data-testid=featured-pack]').exists()).toBe(false);
    });

    it('Sobre destacado: al tocarlo empieza la apertura (ruta de abrir, revelado de v0.6/05)', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(2) });
        await w.get('[data-testid=featured-pack]').trigger('click');
        await vi.waitFor(() => expect(w.find('[data-testid=reveal]').exists()).toBe(true));
        expect(window.axios.post).toHaveBeenCalledWith('/packs.open/10');
    });

    it('V06_28 Otro sobre: tras abrir uno en Inicio dice cuántos quedan y ABRIR OTRO SOBRE abre el siguiente', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(3) });
        await w.get('[data-testid=featured-pack]').trigger('click');
        await vi.waitFor(() => expect(w.find('[data-testid=reveal]').exists()).toBe(true));
        expect(w.get('[data-testid=reveal]').attributes('data-remaining')).toBe('2');
        expect(w.get('[data-testid=reveal]').attributes('data-another')).toBe('true');
        await w.get('[data-testid=again]').trigger('click');
        await vi.waitFor(() => expect(window.axios.post).toHaveBeenLastCalledWith('/packs.open/11'));
    });

    it('V06_28 Con el último sobre no se ofrece otro y A LA COLECCIÓN lleva a la colección', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(1) });
        await w.get('[data-testid=featured-pack]').trigger('click');
        await vi.waitFor(() => expect(w.find('[data-testid=reveal]').exists()).toBe(true));
        expect(w.get('[data-testid=reveal]').attributes('data-another')).toBe('false');
        await w.get('[data-testid=collection]').trigger('click');
        expect(router.visit).toHaveBeenCalledWith('/collection.index');
    });

    it('Sobres: el carrusel lista los sobres y ABRIR SOBRE abre el elegido', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(2) });
        await w.get('[data-testid=link-packs]').trigger('click');
        expect(w.findAll('[data-testid^=carousel-pack-]')).toHaveLength(2);
        await w.get('[data-testid=carousel-pack-11]').trigger('click');
        await w.get('[data-testid=open-pack]').trigger('click');
        expect(window.axios.post).toHaveBeenCalledWith('/packs.open/11');
    });

    it('Móvil: JUGAR va en un dock pegado sobre la barra inferior y no hay desplazamiento horizontal propio', () => {
        const w = mountWith({ unopenedPacks: unopened(1) });
        const dock = w.get('[data-testid=play-dock]');
        expect(dock.classes()).toContain('sticky');
        expect(dock.classes().join(' ')).toContain('bottom-[calc(64px');
        expect(dock.find('[data-testid=entry-play]').exists()).toBe(true);
        expect(w.html()).not.toContain('overflow-x-scroll');
        expect(w.get('[data-testid=link-settings]').attributes('href')).toBe('/settings.index');
    });
});

describe('Inicio como el diseño (v0.6/25, GAP-095)', () => {
    const unopened = (n) => ({ count: n, byType: { normal: n }, packs: Array.from({ length: n }, (_, i) => ({ id: 10 + i, type: 'normal', name: 'Normal' })) });
    const mountWith = (extra) => {
        mountMenu(extra);
        return mount(Menu, { global: { mocks: { route: fakeRoute }, stubs: { AppShell: Stub() } } });
    };

    it('CAP23_Cabecera se ve el logo en neón, el lema y el nick', () => {
        const w = mountWith({});
        const brand = w.get('[data-testid=brand]');
        expect(brand.find('[data-testid=brand-logo]').exists()).toBe(true);
        expect(brand.get('h1').text()).toBe('STRAMERS');
        expect(brand.get('h1').classes().join(' ')).toContain('neon');
        expect(brand.text()).toContain('El juego de cartas del directo');
        expect(brand.get('[data-testid=brand-nick]').text()).toBe('ana');
    });

    it('CAP23_Sobre destacado: con sobres, el primero va destacado con foco, NUEVO y contador', () => {
        const w = mountWith({ unopenedPacks: unopened(3) });
        expect(w.get('[data-testid=featured-spotlight]').exists()).toBe(true);
        expect(w.get('[data-testid=featured-pack]').exists()).toBe(true);
        expect(w.get('[data-testid=pack-new]').text()).toBe('NUEVO');
        expect(w.get('[data-testid=featured-count]').text()).toContain('3');
    });

    it('CAP23_Sobre destacado: sin sobres no aparece', () => {
        const w = mountWith({ unopenedPacks: unopened(0) });
        expect(w.find('[data-testid=featured-spotlight]').exists()).toBe(false);
        expect(w.find('[data-testid=featured-pack]').exists()).toBe(false);
    });

    it('CAP23_JUGAR mide al menos 358×76 px y dice «Partida rápida»', () => {
        const w = mountWith({});
        const play = w.get('[data-testid=entry-play]');
        expect(play.get('[data-testid=action-title]').text()).toBe('JUGAR');
        expect(play.get('[data-testid=action-subtitle]').text()).toBe('Partida rápida');
        expect(play.find('[data-testid=action-arrow]').exists()).toBe(true);
        const cls = play.classes().join(' ');
        expect(cls).toContain('min-h-[76px]');
        expect(cls).toContain('min-w-[min(358px,100%)]');
    });

    it('CAP23_Sin desplazamiento horizontal: nada fuerza un ancho mayor que 360 px', () => {
        const w = mountWith({ unopenedPacks: unopened(2) });
        expect(w.html()).not.toMatch(/overflow-x-(scroll|auto)/);
        expect(w.html()).not.toMatch(/(?<![-\w])w-\[(3[6-9]\d|[4-9]\d\d)px\]/);
        expect(w.get('[data-testid=home-layout]').classes().join(' ')).toContain('min-w-0');
    });
});

describe('Inicio fiel al diseño (v0.6/37)', () => {
    const unopened = (n) => ({ count: n, byType: { normal: n }, packs: Array.from({ length: n }, (_, i) => ({ id: 10 + i, type: 'normal', name: 'Normal' })) });
    const mountWith = (extra) => {
        mountMenu(extra);
        return mount(Menu, { global: { mocks: { route: fakeRoute }, stubs: { AppShell: Stub() } } });
    };

    it('CAP23_Composición: la lista de secciones tiene un icono por fila y el orden de la imagen', () => {
        const w = mountWith({ unopenedPacks: unopened(2) });
        const ids = ['link-packs', 'link-collection', 'link-decks', 'link-settings'];
        ids.forEach((id) => expect(w.get(`[data-testid=${id}]`).find('[data-testid=pixel-icon]').exists()).toBe(true));
        const html = w.html();
        const pos = ['brand', 'home-links', 'featured-spotlight', 'play-dock'].map((k) => html.indexOf(`data-testid="${k}"`));
        expect(pos[0]).toBeLessThan(pos[1]);
        expect(pos[1]).toBeLessThan(pos[2]);
        expect(pos[2]).toBeLessThan(pos[3]);
        expect(w.get('[data-testid=home-links]').classes()).toContain('grid-cols-1');
    });

    it('CAP23_Resumen y dificultad ya no son paneles grandes', () => {
        const w = mountWith({});
        expect(w.get('[data-testid=player-summary]').classes().join(' ')).not.toContain('border-[3px]');
        expect(w.get('[data-testid=play-card]').classes().join(' ')).not.toContain('border-[3px]');
        expect(w.get('[data-testid=difficulty]').exists()).toBe(true);
    });

    it('CAP23_Chips: el icono y el texto de las monedas van en la misma línea', () => {
        const w = mountWith({ coins: 5 });
        const classes = w.get('[data-testid=coins]').classes();
        expect(classes).toContain('inline-flex');
        expect(classes).toContain('items-center');
        expect(classes).toContain('whitespace-nowrap');
    });

    it('CAP23_En escritorio el bloque JUGAR no queda pegado encima de otros', () => {
        const w = mountWith({});
        expect(w.get('[data-testid=play-dock]').classes()).toContain('lg:static');
    });
});
