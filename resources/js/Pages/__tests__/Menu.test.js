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

describe('Inicio rehecho (v0.6/49)', () => {
    const mk = (n, expansion) => Array.from({ length: n }, (_, i) => ({ id: (expansion === 'glitch' ? 50 : 10) + i, type: 'normal', name: 'Normal', expansion }));
    const unopened = (...packs) => ({ count: packs.length, byType: { normal: packs.length }, packs });
    const mountWith = (extra) => {
        mountMenu(extra);
        return mount(Menu, { global: { mocks: { route: fakeRoute }, stubs: { AppShell: Stub(), Bell: Stub('span') } } });
    };

    it('CAP23_Opciones: encuentra todas las acciones que ofrecía Inicio', () => {
        const w = mountWith({ tutorialOffer: true, unopenedPacks: unopened(...mk(2, 'directo')), notifications: { unread: 3 } });
        const found = {
            jugar: w.find('[data-testid=entry-play]').exists(),
            dificultad: w.findAll('[data-testid^=difficulty-]').length === 3,
            mazo: w.get('[data-testid=selected-deck]').text() === 'Mazo: Mi mazo' && w.get('[data-testid=deck-change]').attributes('href') === '/decks.index',
            amigo: w.get('[data-testid=entry-friend]').attributes('href') === '/friends.index',
            tutorial: w.find('[data-testid=tutorial-start]').exists() && w.find('[data-testid=tutorial-skip-offer]').exists(),
            sobre: w.find('[data-testid=featured-pack]').exists(),
            sobres: w.find('[data-testid=link-packs]').exists(),
            coleccion: w.get('[data-testid=link-collection]').attributes('href') === '/collection.index',
            mazos: w.get('[data-testid=link-decks]').attributes('href') === '/decks.index',
            ajustes: w.get('[data-testid=link-settings]').attributes('href') === '/settings.index',
            notificaciones: w.find('[data-testid=player-bell]').exists(),
            nivel: w.find('[data-testid=level-chip]').exists() && w.find('[data-testid=xp-bar]').exists(),
            registro: w.find('[data-testid=record]').exists(),
        };
        expect(Object.entries(found).filter(([, ok]) => !ok).map(([k]) => k)).toEqual([]);
        expect(w.find('[data-testid=entry-continue]').exists()).toBe(false);
        expect(mountWith({ currentMatch: 4 }).find('[data-testid=entry-continue]').exists()).toBe(true);
    });

    it('CAP23_Cambiar mazo y dificultad: la línea bajo «Partida rápida» los despliega', async () => {
        const w = mountWith({ suggestedDifficulty: 'hard' });
        const line = w.get('[data-testid=play-settings]');
        expect(line.text()).toContain('Mazo: Mi mazo');
        expect(line.text()).toContain('Difícil');
        expect(line.attributes('aria-expanded')).toBe('false');
        await line.trigger('click');
        expect(line.attributes('aria-expanded')).toBe('true');
        expect(w.get('[data-testid=difficulty]').isVisible()).toBe(true);
    });

    it('CAP23_Sin barra superior duplicada, sin nick repetido ni planeta del logo', () => {
        const w = mountWith({});
        expect(w.text().split('ana')).toHaveLength(2);
        expect(w.find('[data-testid=top-title]').exists()).toBe(false);
        expect(w.get('[data-testid=brand-logo]').attributes('data-icon')).toBe('monitor');
        expect(w.get('[data-testid=brand] h1').text()).toBe('STRAMERS');
        expect(w.get('[data-testid=brand] h1').classes()).toContain('text-action');
        expect(w.get('[data-testid=brand]').text()).toContain('El juego de cartas del directo');
    });

    it('CAP23_Las monedas aparecen una sola vez en el contenido de Inicio', () => {
        const w = mountWith({ coins: 77 });
        expect(w.text().match(/77/g)).toHaveLength(1);
    });

    it('CAP23_Sobre destacado: el de la expansión más reciente con sobres sin abrir; con NUEVO, ×N y la indicación', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(...mk(3, 'directo'), ...mk(2, 'glitch')) });
        expect(w.get('[data-testid=featured-pack] [data-testid=pack-sleeve]').attributes('data-expansion')).toBe('glitch');
        expect(w.get('[data-testid=pack-new]').text()).toBe('NUEVO');
        expect(w.get('[data-testid=featured-count]').text()).toBe('×2');
        expect(w.get('[data-testid=featured-spotlight]').text()).toContain('Toca el sobre para abrirlo');
        await w.get('[data-testid=featured-pack]').trigger('click');
        expect(window.axios.post).toHaveBeenCalledWith('/packs.open/50');
    });

    it('CAP23_Escritorio: ficha de la expansión con ABRIR AHORA y los demás sobres en fila con contador y nombre', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(...mk(3, 'directo'), ...mk(2, 'glitch')) });
        expect(w.get('[data-testid=featured-card]').text()).toContain('GLITCH');
        const others = w.findAll('[data-testid^=other-pack-]');
        expect(others).toHaveLength(1);
        expect(others[0].text()).toContain('×3');
        expect(others[0].text()).toContain('DIRECTO');
        expect(w.text()).toContain('Cada expansión llega gratis y se anuncia aquí.');
        await w.get('[data-testid=featured-open]').trigger('click');
        expect(window.axios.post).toHaveBeenCalledWith('/packs.open/50');
    });

    it('CAP23_Escritorio: tocar uno de los demás sobres abre el de su expansión', async () => {
        window.axios = { post: vi.fn().mockResolvedValue({ data: { cards: [], balance: 5 } }) };
        const w = mountWith({ unopenedPacks: unopened(...mk(3, 'directo'), ...mk(2, 'glitch')) });
        await w.get('[data-testid=other-pack-directo]').trigger('click');
        expect(window.axios.post).toHaveBeenCalledWith('/packs.open/10');
    });

    it('CAP23_Sin sobres: se ve el de la última expansión, pero sin acción de abrir', () => {
        const w = mountWith({ unopenedPacks: unopened() });
        expect(w.get('[data-testid=featured-idle] [data-testid=pack-sleeve]').exists()).toBe(true);
        expect(w.find('[data-testid=featured-pack]').exists()).toBe(false);
        expect(w.find('[data-testid=featured-open]').exists()).toBe(false);
        expect(w.find('[data-testid=featured-count]').exists()).toBe(false);
        expect(w.text()).not.toContain('Toca el sobre');
    });

    it('CAP23_Pulgar: JUGAR mide 358×76 como mínimo y va en un dock sobre la barra de pestañas', () => {
        const w = mountWith({});
        const dock = w.get('[data-testid=play-dock]');
        expect(dock.classes()).toContain('sticky');
        expect(dock.classes().join(' ')).toContain('bottom-[calc(64px');
        const cls = dock.get('[data-testid=entry-play]').classes().join(' ');
        expect(cls).toContain('min-h-[76px]');
        expect(cls).toContain('min-w-[min(358px,100%)]');
        expect(dock.get('[data-testid=entry-play] [data-testid=action-subtitle]').text()).toBe('Partida rápida');
    });

    it('CAP23_Escritorio: accesos a la izquierda y sobre a la derecha, y sin desplazamiento horizontal', () => {
        const w = mountWith({ unopenedPacks: unopened(...mk(2, 'directo')) });
        const html = w.html();
        expect(html.indexOf('data-testid="home-links"')).toBeLessThan(html.indexOf('data-testid="featured-spotlight"') + 100000);
        expect(w.get('[data-testid=home-layout]').classes().join(' ')).toMatch(/lg:grid-cols-/);
        expect(w.get('[data-testid=home-links]').classes().join(' ')).toContain('lg:col-start-1');
        expect(w.get('[data-testid=featured-spotlight]').classes().join(' ')).toContain('lg:col-start-2');
        expect(html).not.toMatch(/overflow-x-(scroll|auto)/);
        expect(html).not.toMatch(/(?<![-\w])w-\[(3[6-9]\d|[4-9]\d\d)px\]/);
        expect(w.get('[data-testid=home-layout]').classes().join(' ')).toContain('min-w-0');
    });

    it('CAP23_Sobres: la lista de accesos lleva al carrusel y vuelve', async () => {
        const w = mountWith({ unopenedPacks: unopened(...mk(2, 'directo')) });
        expect(w.get('[data-testid=unopened-count]').text()).toBe('2');
        await w.get('[data-testid=link-packs]').trigger('click');
        expect(w.find('[data-testid=packs-view]').exists()).toBe(true);
        await w.get('[data-testid=packs-back]').trigger('click');
        expect(w.find('[data-testid=packs-view]').exists()).toBe(false);
    });

    it('V06_55 sin sobres, Inicio no anuncia una expansión sin cartas en el catálogo y anuncia la más reciente con cartas', () => {
        const w = mountMenu({ unopenedPacks: { count: 0, packs: [] }, catalogExpansions: ['directo'] });
        const card = w.get('[data-testid=featured-card]').text();
        expect(card).toContain('DIRECTO');
        expect(card).not.toContain('GLITCH');
        expect(w.get('[data-testid=pack-sleeve]').attributes('data-expansion')).toBe('directo');
    });
});
