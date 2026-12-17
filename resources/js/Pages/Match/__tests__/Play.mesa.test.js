// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch } from '../../../Game/engine/__tests__/helpers.js';
import { playVisuals } from '../../../Game/ui/effects.js';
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

const css = readFileSync(resolve(process.cwd(), 'resources/css/match-design.css'), 'utf8');

function mountPlay(units = 0) {
    const state = newMatch(9);
    giveTurn(state, 0);
    const props = { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0) };

    return mount(Play, { props });
}

describe('la mesa se parece a la imagen (v0.6/36)', () => {
    it('CAP23_F01_AC03 Mesa: cartas cuadradas y compactas, con el mismo tamaño que los huecos y sin estirarse', () => {
        expect(css).toMatch(/\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*aspect-ratio: 1/);
        expect(css).toMatch(/\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*width: min\(80px, calc\(\(100% - 16px\) \/ 5\)\)/);
        expect(css).toMatch(/\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*min-width: 0/);
        expect(css).toMatch(/\.match \.board \{[^}]*overflow: hidden/);
    });

    it('CAP23_F01_AC03 Mesa: los 5 huecos siempre están en la mesa propia y la unidad muestra nombre, ataque y vida', () => {
        const wrapper = mountPlay();
        const own = wrapper.get('[data-drop=board]');
        expect(own.findAll('.card, .slot')).toHaveLength(5);
        for (const card of own.findAll('.card')) {
            expect(card.find('.name').exists()).toBe(true);
            expect(card.find('.stat.atk').exists()).toBe(true);
            expect(card.find('.stat.hp').exists()).toBe(true);
        }
    });

    it('CAP23_F01_AC04 Mano: las 7 cartas caben en el ancho sin cortes (encogen y se solapan)', () => {
        expect(css).toMatch(/\.match \.hand \{[^}]*width: 100%/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*flex: 0 1/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*min-width: 0/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*margin-inline: -/);
        expect(css).toMatch(/\.match \.hand-wrap \{[^}]*overflow: visible/);
    });

    it('CAP23_F01_AC04 Pulgar: en móvil la mesa ocupa la pantalla y mano, bits y FIN DE TURNO quedan abajo', () => {
        expect(css).toMatch(/@media \(max-width: 600px\)[\s\S]*\.match \.table \{[^}]*min-height: calc\(100dvh/);
        expect(css).toMatch(/\.match \.hand-wrap \{[^}]*margin-top: auto/);
        expect(css).toMatch(/\.match \.dock \{[^}]*flex-wrap: nowrap/);
    });

    it('CAP23_F01_AC04 Sin desplazamiento horizontal ni cortes a 360, 390 y 1280 px', () => {
        expect(css).toMatch(/\.match \{[^}]*overflow-x: clip/);
        expect(css).toMatch(/\.match \.wrap, \.match \.table, \.match \.stage \{[^}]*min-width: 0/);
    });

    it('CAP23_F01_AC04 Cinta «TU TURNO» entre las dos mesas y etiqueta BITS en tamaño normal', () => {
        const wrapper = mountPlay();
        expect(wrapper.get('.mid [data-testid=turn]').text()).toMatch(/Tu turno/);
        expect(css).toMatch(/\.match \.status \.turn \{[^}]*text-transform: uppercase/);
        expect(css).toMatch(/\.match \.bits-label \{[^}]*font-size: 1em/);
    });

    it('CAP23_F01_AC04 El flotante «+1 bit» sale por debajo del retrato, no sobre el nombre del canal', () => {
        document.body.innerHTML = '<div id="root"><section class="table"><div data-key="face0"></div></section></div><div id="fxLayer"></div>';
        const root = document.getElementById('root');
        root.querySelector('[data-key=face0]').getBoundingClientRect = () => ({ left: 100, top: 200, width: 200, height: 60, right: 300, bottom: 260 });
        Element.prototype.animate = () => ({ onfinish: null });
        playVisuals(root, document.getElementById('fxLayer'), { floats: [{ key: 'face0', text: '+1 bit', kind: 'bit' }], dying: [], shake: false }, {});
        const el = document.querySelector('.float.bit');
        expect(parseFloat(el.style.top)).toBeGreaterThanOrEqual(260 - 10);
        expect(parseFloat(el.style.left)).toBeGreaterThan(200);
    });
});
