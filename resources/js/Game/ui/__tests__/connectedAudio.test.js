// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch } from '../../engine/__tests__/helpers.js';

// Espía del módulo de audio: la salida real por AudioContext queda cubierta en audio.test.js.
const calls = { sfx: [], music: [] };
vi.mock('@/audio', () => ({
    sfx: { play: (n) => calls.sfx.push(n) },
    music: { play: (...a) => calls.music.push(['play', ...a]), stop: () => calls.music.push(['stop']), setTension: () => {} },
    setEnabled: () => true,
    isEnabled: () => true,
    listenForUnlock: () => {},
}));
vi.mock('@inertiajs/vue3', () => ({
    Head: { render: () => null },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() },
    usePage: () => ({ props: { auth: { user: { id: 1 } } } }),
}));
vi.mock('@/echo', () => ({ getEcho: () => null }));
window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;

import Play from '@/Pages/Match/Play.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import PackReveal from '@/Components/Shop/PackReveal.vue';

beforeEach(() => { calls.sfx.length = 0; calls.music.length = 0; });

const mountPlay = () => {
    const state = newMatch(9);
    giveTurn(state, 0);
    return mount(Play, { props: { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0), friend: false } });
};

describe('audio conectado (v0.6/35)', () => {
    it('Música: al montar la partida suena una pista de partida y al desmontarla se para', () => {
        const w = mountPlay();
        expect(calls.music[0][0]).toBe('play');
        expect(calls.music[0][1]).toBe('partida');
        w.unmount();
        expect(calls.music.at(-1)).toEqual(['stop']);
    });

    it('Sin música en el menú: montar un botón no arranca música', () => {
        mount(PixelButton, { slots: { default: 'Jugar' } });
        expect(calls.music).toEqual([]);
    });

    it('Interfaz: pulsar un PixelButton dispara clic', async () => {
        const w = mount(PixelButton, { slots: { default: 'Jugar' } });
        await w.get('button').trigger('click');
        expect(calls.sfx).toEqual(['clic']);
    });

    it('Sobres: abrir dispara temblor, rasgado y destello, y un sonido por rareza', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const cards = ['comun', 'rara', 'epica', 'legendaria'].map((rarity, i) => ({ card: { id: i, name: `C${i}`, category: 'streamer', rarity, cost: 1, attack: 1, health: 1, text: '' }, isNew: true, coins: 0 }));
        const w = mount(PackReveal, { props: { pack: 'Normal', cards, balance: 1 }, global: { stubs: { Card: { template: '<div />' } } } });
        await w.get('[data-testid=sealed]').trigger('click');
        vi.advanceTimersByTime(700);
        await w.vm.$nextTick();
        expect(calls.sfx).toEqual(expect.arrayContaining(['temblor', 'rasgado', 'destello']));
        calls.sfx.length = 0;
        for (const el of w.findAll('[data-testid=face-down]')) await el.trigger('click');
        expect(calls.sfx.filter((n) => n !== 'clic')).toEqual(['plop', 'ding', 'acorde', 'fanfarria']);
        vi.useRealTimers();
    });

    it('Silencio: con el sonido apagado no se crea ningún contexto ni nodo', async () => {
        vi.resetModules();
        vi.doUnmock('@/audio');
        const created = { n: 0 };
        window.AudioContext = class { constructor() { created.n++; } };
        const { sound } = await import('../sound.js');
        sound.play('clic');
        const { music } = await import('@/audio');
        music.play('partida');
        expect(created.n).toBe(0);
    });
});
