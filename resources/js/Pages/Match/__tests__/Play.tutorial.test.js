// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch } from '../../../Game/engine/__tests__/helpers.js';
import { router } from '@inertiajs/vue3';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));
vi.mock('@/Game/ui/sound.js', () => {
    const sound = { on: false, play: () => {}, toggle: () => (sound.on = !sound.on) };

    return { sound };
});

const state = newMatch(9);
giveTurn(state, 0);
// Como el servidor en el tutorial: de todo lo legal, solo la acción del paso (aquí, jugar una carta sin objetivo).
const stepAction = legalActionsFor(state, 0).find((a) => a.type === 'play' && a.targets.length === 0);

function mountPlay(tutorial, legalActions = legalActionsFor(state, 0), extra = {}) {
    const props = { matchId: 1, seq: 0, view: viewFor(state, 0), legalActions, events: filterEvents([], 0), tutorial, ...extra };

    return mount(Play, { props, attachTo: document.body });
}

const reply = (tutorial) => ({ data: { seq: 1, events: [], steps: [], view: viewFor(state, 0), legalActions: [{ type: 'endTurn' }], over: null, tutorial } });

describe('pantalla del tutorial', () => {
    it('CAP22_F01_AC02 con el tutorial en curso muestra el aviso del paso y «Siguiente» solo en los informativos', async () => {
        const wrapper = mountPlay({ step: 0, total: 5, done: false });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="coach-bubble"]').text()).toContain('bits');
        expect(wrapper.find('[data-testid="coach-next"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Tutorial');

        await wrapper.find('[data-testid="coach-next"]').trigger('click');
        expect(wrapper.find('[data-testid="coach-bubble"]').text()).toContain('Streamer');
        expect(wrapper.find('[data-testid="coach-next"]').exists()).toBe(false); // el paso de acción no se salta con «Siguiente»
        wrapper.unmount();
    });

    it('CAP22_F01_AC07 al terminar el tutorial se ofrece volver al inicio, sin resultado ni recompensas', async () => {
        const wrapper = mountPlay({ step: 5, total: 5, done: true });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="tutorial-done"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(false);
        expect(wrapper.text()).not.toMatch(/monedas|XP|logro/i);
        wrapper.unmount();
    });

    it('CAP22_F01_AC04 la respuesta que cierra el tutorial trae el sobre del servidor: se anuncia y se revela sin «Continuar»', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
        const card = { id: 'streamer', name: 'Streamer', cost: 1, rarity: 'comun', category: 'streamer', text: '', isUnit: true, atk: 1, hp: 1 };
        const tutorialPack = { pack: 'Normal', balance: 1050, cards: [{ slug: 'streamer', name: 'Streamer', rarity: 'comun', isNew: false, coins: 50, card }] };
        const done = reply({ step: 5, total: 5, done: true });
        done.data.tutorialPack = tutorialPack;
        window.axios = { post: vi.fn().mockResolvedValue(done), get: vi.fn() };
        const wrapper = mountPlay({ step: 4, total: 5, done: false }, [stepAction]);
        expect(wrapper.find('[data-testid="tutorial-gift"]').exists()).toBe(false); // antes del final, nada

        await wrapper.get('[data-testid="coach-next"]').trigger('click');
        await wrapper.get(`[data-hand="${stepAction.handIndex}"]`).trigger('click');
        await flushPromises();

        expect(wrapper.get('[data-testid="tutorial-gift"]').text()).toContain('sobre Normal gratis');
        expect(wrapper.find('[data-testid="reveal"]').exists()).toBe(true);
        await wrapper.get('[data-testid="sealed"]').trigger('click'); // v0.6/05: «PULSA PARA ABRIR»
        await vi.advanceTimersByTimeAsync(2000); // el revelado automático gira la carta
        expect(wrapper.find('[data-testid="face-up"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="final"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="tutorial-done"]').text()).not.toContain('Continuar');
        wrapper.unmount();
        vi.useRealTimers();
    });

    it('CAP22_F01_AC04 al recargar la pantalla de fin, el sobre que llega como prop se vuelve a revelar', async () => {
        const card = { id: 'streamer', name: 'Streamer', cost: 1, rarity: 'comun', category: 'streamer', text: '', isUnit: true, atk: 1, hp: 1 };
        const tutorialPack = { pack: 'Normal', balance: 1050, cards: [{ slug: 'streamer', name: 'Streamer', rarity: 'comun', isNew: true, coins: 0, card }] };
        const wrapper = mountPlay({ step: 5, total: 5, done: true }, [], { tutorialPack });
        await wrapper.vm.$nextTick();

        expect(wrapper.get('[data-testid="tutorial-gift"]').text()).toContain('sobre Normal gratis');
        expect(wrapper.find('[data-testid="reveal"]').exists()).toBe(true);
        wrapper.unmount();
    });

    it('CAP22_F01_AC03 «Saltar tutorial» está siempre visible durante el tutorial, lo pide al servidor y no sale en otras partidas ni al terminar', async () => {
        const wrapper = mountPlay({ step: 0, total: 5, done: false });
        await wrapper.vm.$nextTick();
        await wrapper.get('[data-testid="tutorial-skip"]').trigger('click');
        expect(router.post).toHaveBeenCalledWith('/tutorial.skip');
        wrapper.unmount();

        const done = mountPlay({ step: 5, total: 5, done: true });
        await done.vm.$nextTick();
        expect(done.find('[data-testid="tutorial-skip"]').exists()).toBe(false);
        done.unmount();

        const normal = mountPlay(null);
        await normal.vm.$nextTick();
        expect(normal.find('[data-testid="tutorial-skip"]').exists()).toBe(false);
        normal.unmount();
    });

    it('una partida normal no muestra avisos', async () => {
        const wrapper = mountPlay(null);
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(false);
        wrapper.unmount();
    });

    it('CAP22_F01_AC02 con solo la acción del paso ofrecida se puede tocar la carta, se envía y el aviso avanza con la respuesta', async () => {
        window.axios = { post: vi.fn().mockResolvedValue(reply({ step: 1, total: 5, done: false })), get: vi.fn() };
        const wrapper = mountPlay({ step: 0, total: 5, done: false }, [stepAction]);
        await wrapper.get('[data-testid="coach-next"]').trigger('click');
        expect(wrapper.get('[data-testid="coach-bubble"]').text()).toContain('Streamer');

        await wrapper.get(`[data-hand="${stepAction.handIndex}"]`).trigger('click');
        await flushPromises();

        expect(window.axios.post).toHaveBeenCalledWith('/match.act', { seq: 1, action: stepAction });
        expect(wrapper.get('[data-testid="coach-bubble"]').text()).toContain('despertar'); // el servidor dijo paso 1: pasar turno
        wrapper.unmount();
    });

    it('CAP22_F01_AC02 al cambiar de paso vuelven a salir los avisos informativos del paso nuevo', async () => {
        window.axios = { post: vi.fn().mockResolvedValue(reply({ step: 4, total: 5, done: false })), get: vi.fn() };
        const wrapper = mountPlay({ step: 0, total: 5, done: false }, [stepAction]);
        await wrapper.get('[data-testid="coach-next"]').trigger('click'); // ya pasó el aviso de bits
        await wrapper.get(`[data-hand="${stepAction.handIndex}"]`).trigger('click');
        await flushPromises();

        expect(wrapper.get('[data-testid="coach-bubble"]').text()).toContain('viewers'); // el informativo del paso 4 no se salta
        expect(wrapper.find('[data-testid="coach-next"]').exists()).toBe(true);
        wrapper.unmount();
    });

    it('CAP22_F01_AC02 «Pasar turno» solo se activa si el paso permite pasar turno', async () => {
        const wrapper = mountPlay({ step: 1, total: 5, done: false }, [stepAction]);
        await wrapper.vm.$nextTick();
        expect(wrapper.get('[data-testid="end-turn"]').attributes('disabled')).toBeDefined();
        wrapper.unmount();

        const end = mountPlay({ step: 1, total: 5, done: false }, [{ type: 'endTurn' }]);
        await end.vm.$nextTick();
        expect(end.get('[data-testid="end-turn"]').attributes('disabled')).toBeUndefined();
        end.unmount();
    });

    it('CAP22_F01_AC06 en móvil, con la hoja de la carta abierta no hay aviso encima y se juega desde ella', async () => {
        const original = window.matchMedia;
        window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} });
        window.axios = { post: vi.fn().mockResolvedValue(reply({ step: 1, total: 5, done: false })), get: vi.fn() };
        const wrapper = mountPlay({ step: 0, total: 5, done: false }, [stepAction]);
        await wrapper.get('[data-testid="coach-next"]').trigger('click');
        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(true);

        await wrapper.get(`[data-hand="${stepAction.handIndex}"]`).trigger('click');
        expect(wrapper.find('[data-testid="peek"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(false); // la hoja (z-25) no queda a oscuras
        expect(wrapper.find('[data-testid="tutorial-skip"]').exists()).toBe(false); // «Saltar tutorial» tampoco tapa la hoja (CAP22_F01_AC03)
        expect(wrapper.get('[data-testid="peek-play"]').attributes('disabled')).toBeUndefined();

        await wrapper.get('[data-testid="peek-play"]').trigger('click');
        await flushPromises();
        expect(window.axios.post).toHaveBeenCalledTimes(1);
        expect(wrapper.find('[data-testid="coachmark"]').exists()).toBe(true); // cerrada la hoja vuelve el aviso
        wrapper.unmount();
        window.matchMedia = original;
    });

    it('CAP22_F01_AC06 el aviso no intercepta toques: lo que bloquea es el servidor, no la capa (CSS fuente)', () => {
        const source = readFileSync(resolve(process.cwd(), 'resources/js/Components/Tutorial/Coachmark.vue'), 'utf8');

        expect(source).toMatch(/\.coach\s*\{[^}]*pointer-events:\s*none/);
    });
});
