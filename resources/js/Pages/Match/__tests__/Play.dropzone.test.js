// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch, setBoard, setHand } from '../../../Game/engine/__tests__/helpers.js';
import Play from '../Play.vue';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock('@inertiajs/vue3', () => ({ Head: { render: () => null }, router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() }, usePage: () => ({ props: { auth: { user: { id: 1 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));

/** Mano [barata, cara] con `bits` bits y mesa de `board` creadores listos. */
function mountPlay({ bits = 1, hand = ['streamer', 'chungus'], board = [] } = {}) {
    const state = newMatch(9);
    giveTurn(state, 0, bits);
    setHand(state, 0, hand);
    setBoard(state, 0, board);
    const wrapper = mount(Play, { props: { matchId: 1, seq: 1, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: [] }, attachTo: document.body });

    return { wrapper, state };
}
const pointer = (type, x, y) => new PointerEvent(type, { clientX: x, clientY: y, pointerType: 'mouse', bubbles: true });

describe('jugable, zona de soltado y fin de turno (v0.6/02, GAP-090)', () => {
    it('GAP090_JUGABLE una carta con coste ≤ bits lleva el borde de jugable y la de coste > bits está apagada', () => {
        const { wrapper, state } = mountPlay({ bits: 1 });
        const [a, b] = wrapper.findAll('[data-hand]');

        expect(state.cards.streamer.cost).toBeLessThanOrEqual(1);
        expect(a.classes()).toContain('playable');
        expect(b.classes()).toContain('unplayable');
        wrapper.unmount();
    });

    it('GAP090_SOLTADO al arrastrar una unidad se ilumina la mesa y, sobre ella, se enseña dónde quedará', async () => {
        const { wrapper } = mountPlay();
        const zone = wrapper.get('[data-drop=board]');
        const card = wrapper.get('[data-hand="0"]');
        const at = vi.spyOn(document, 'elementFromPoint').mockReturnValue(zone.element);
        const table = wrapper.get('#table');

        card.element.dispatchEvent(pointer('pointerdown', 100, 400));
        expect(zone.classes()).not.toContain('drop-valid');
        table.element.dispatchEvent(pointer('pointermove', 110, 300));
        await wrapper.vm.$nextTick();

        expect(zone.classes()).toContain('drop-valid');
        expect(zone.classes()).toContain('drop-over');
        expect(wrapper.find('[data-testid=drop-ghost]').exists()).toBe(true);
        expect(wrapper.get('[data-hand="0"]').classes()).toContain('dragging');

        at.mockReturnValue(null);
        table.element.dispatchEvent(pointer('pointermove', 110, 500));
        await wrapper.vm.$nextTick();

        expect(zone.classes()).toContain('drop-valid');
        expect(zone.classes()).not.toContain('drop-over');
        expect(wrapper.find('[data-testid=drop-ghost]').exists()).toBe(false);
        at.mockRestore();
        wrapper.unmount();
    });

    it('GAP090_SOLTADO soltar fuera de la zona no juega la carta', async () => {
        const { wrapper } = mountPlay();
        const table = wrapper.get('#table');
        vi.spyOn(document, 'elementFromPoint').mockReturnValue(null);

        wrapper.get('[data-hand="0"]').element.dispatchEvent(pointer('pointerdown', 100, 400));
        table.element.dispatchEvent(pointer('pointermove', 110, 300));
        table.element.dispatchEvent(pointer('pointerup', 110, 300));
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[data-hand="0"]').classes()).not.toContain('dragging');
        expect(wrapper.vm.$.setupState.m.ui.busy).toBe(false);
        vi.restoreAllMocks();
        wrapper.unmount();
    });

    it('GAP090_FIN_DE_TURNO el botón late solo cuando no queda ninguna jugada', () => {
        const none = mountPlay({ bits: 0, hand: ['chungus'] });
        const some = mountPlay({ bits: 10 });

        expect(none.wrapper.get('#endTurn').classes()).toContain('pulse');
        expect(some.wrapper.get('#endTurn').classes()).not.toContain('pulse');
        none.wrapper.unmount();
        some.wrapper.unmount();
    });
});
