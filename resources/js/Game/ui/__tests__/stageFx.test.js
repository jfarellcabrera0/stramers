// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest';
import { playVisuals } from '../effects.js';
import { visualsFor } from '../visuals.js';

const cards = { andorra: { name: 'Andorra', rarity: 'comun' } };
const swap = [{ type: 'stageSet', channel: 0, card: 'andorra', replaced: 'otro' }];

describe('animación al echar un escenario (CAP19-F03)', () => {
    it('CAP19_F03_AC02 playVisuals anima la salida y la entrada, y no anima con movimiento reducido', () => {
        vi.useFakeTimers();
        const root = document.createElement('div');
        root.innerHTML = '<div class="table"><button data-key="stage"></button></div>';
        const tile = root.querySelector('[data-key="stage"]');
        tile.animate = vi.fn(() => ({}));
        const layer = document.createElement('div');
        layer.animate = undefined;
        const ghostAnimate = vi.fn(() => ({}));
        const proto = HTMLElement.prototype;
        proto.animate = ghostAnimate;
        const rect = { left: 1, top: 2, width: 3, height: 4 };

        playVisuals(root, layer, visualsFor(swap, cards), { stage: rect });
        expect(ghostAnimate).toHaveBeenCalledTimes(1);
        expect(layer.querySelector('.stage-ghost')).not.toBeNull();
        expect(tile.animate).toHaveBeenCalledTimes(1);

        window.matchMedia = () => ({ matches: true });
        tile.animate.mockClear();
        playVisuals(root, layer, visualsFor(swap, cards), { stage: rect });
        expect(tile.animate).not.toHaveBeenCalled();

        delete window.matchMedia;
        delete proto.animate;
        vi.useRealTimers();
    });
});
