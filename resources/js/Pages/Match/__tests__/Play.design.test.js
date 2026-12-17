// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { filterEvents, legalActionsFor, viewFor } from '../../../Game/engine/index.js';
import { giveTurn, newMatch } from '../../../Game/engine/__tests__/helpers.js';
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

function mountPlay() {
    const state = newMatch(9);
    giveTurn(state, 0);
    const props = { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0), rivalNick: 'Luis' };

    return { wrapper: mount(Play, { props }), state };
}

const css = readFileSync(resolve(process.cwd(), 'resources/css/match-design.css'), 'utf8');

describe('la mesa sigue el diseño (v0.6/27)', () => {
    it('CAP23_F01_AC01 Retratos: los dos canales se ven como retrato con su vida, sin el bloque «Canal rival»', () => {
        const { wrapper } = mountPlay();
        const portraits = wrapper.findAll('.portrait');

        expect(portraits).toHaveLength(2);
        for (const p of portraits) {
            expect(p.find('[data-testid=viewers]').text()).toBe('20');
            expect(p.find('[data-testid=life]').exists()).toBe(true);
            expect(p.find('.crowd').exists()).toBe(false);
        }
        expect(wrapper.text()).not.toContain('Canal rival');
        expect(wrapper.findAll('[data-testid=life]')[0].attributes('style')).toContain('100%');
    });

    it('CAP23_F01_AC02 Bits: fila de gemas con «BITS n/m» y una gema por bit máximo', () => {
        const { wrapper } = mountPlay();
        const bits = wrapper.findAll('.chip.bits')[1];

        expect(bits.text()).toMatch(/^BITS\s+\d+\/\d+/);
        const gems = bits.findAll('.gem');
        const [n, m] = bits.get('[data-testid=bits]').text().split('/').map(Number);
        expect(gems).toHaveLength(Math.max(m, n));
        expect(gems.filter((g) => g.classes().includes('on'))).toHaveLength(n);
    });

    it('CAP23_F01_AC03 Unidades compactas: los huecos libres de la mesa propia se dibujan discontinuos hasta 5', () => {
        const { wrapper } = mountPlay();
        const own = wrapper.get('[data-drop=board]');

        expect(own.findAll('.card').length + own.findAll('.slot').length).toBe(5);
        expect(css).toMatch(/\.match \.slot \{[^}]*dashed/);
    });

    it('CAP23_F01_AC04 Disposición móvil: mano, bits y FIN DE TURNO van al final, tras la mesa y TU TURNO', () => {
        const { wrapper } = mountPlay();
        const html = wrapper.html();
        const at = (s) => html.indexOf(s);

        expect(at('class="mid')).toBeLessThan(at('data-testid="hand"'));
        expect(at('data-testid="hand"')).toBeLessThan(at('data-testid="end-turn"'));
        expect(wrapper.get('.dock').find('.chip.bits').exists()).toBe(true);
        expect(css).toMatch(/@media \(max-width: 600px\)[\s\S]*\.match \.dock \{[^}]*sticky/);
        expect(css).toMatch(/\.match \.hand \.card:nth-child/); // abanico
        expect(css).toMatch(/@media \(prefers-reduced-motion: reduce\)/);
    });
});
