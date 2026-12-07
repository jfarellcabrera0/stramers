// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { defineComponent, h, nextTick, ref } from 'vue';
import { describe, expect, it } from 'vitest';
import { legalActionsFor, viewFor } from '../../engine/index.js';
import { giveTurn, newMatch } from '../../engine/__tests__/helpers.js';
import { useMatch } from '../useMatch.js';

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });

function mountWith(legalActions) {
    const state = newMatch(9);
    giveTurn(state, 0);
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = useMatch({ initial: { seq: 0, view: viewFor(state, 0), legalActions, events: [] }, send: async () => ({}), root: ref(null), layer: ref(null) });

            return () => h('div');
        },
    }));

    return { api, wrapper };
}

describe('cableado de la pista del turno', () => {
    it('CAP21_F02_AC02 sin acciones legales salvo pasar, la pista dice «Pasa el turno»', () => {
        const { api, wrapper } = mountWith([{ type: 'endTurn' }]);

        expect(api.hint.value).toContain('Pasa el turno');
        wrapper.unmount();
    });

    it('CAP21_F02_AC02 con acciones legales y sin selección, la pista invita a jugar o atacar', () => {
        const { api, wrapper } = mountWith(legalActionsFor(newMatchWithHand(), 0));

        expect(api.hint.value).toBe('Juega una carta o ataca');
        wrapper.unmount();
    });

    it('CAP21_F02_AC02 con una carta de dos objetivos elegida, la pista dice «Elige objetivo N de M» con los del motor', async () => {
        const { api, wrapper } = mountWith([
            { type: 'play', handIndex: 0, targets: [5, 6] },
            { type: 'play', handIndex: 0, targets: [6, 5] },
            { type: 'endTurn' },
        ]);

        api.ui.sel = { type: 'hand', idx: 0, picks: [] };
        await nextTick();
        expect(api.hint.value).toBe('Elige objetivo 1 de 2');

        api.ui.sel = { type: 'hand', idx: 0, picks: [5] };
        await nextTick();
        expect(api.hint.value).toBe('Elige objetivo 2 de 2');
        wrapper.unmount();
    });

    it('CAP21_F02_AC02 con una carta de un solo objetivo, la pista no cuenta objetivos', async () => {
        const { api, wrapper } = mountWith([{ type: 'play', handIndex: 0, targets: [5] }, { type: 'endTurn' }]);

        api.ui.sel = { type: 'hand', idx: 0, picks: [] };
        await nextTick();

        expect(api.hint.value).toBe('Elige un objetivo marcado en rojo');
        wrapper.unmount();
    });
});

function newMatchWithHand() {
    const state = newMatch(9);
    giveTurn(state, 0);

    return state;
}
