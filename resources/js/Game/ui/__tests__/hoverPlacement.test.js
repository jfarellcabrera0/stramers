import { describe, expect, it } from 'vitest';
import { placePreview } from '../hoverPlacement.js';

const size = { w: 200, h: 300 };
const view = { w: 1280, h: 720 };
const inside = (p) => p.x >= 0 && p.y >= 0 && p.x + size.w <= view.w && p.y + size.h <= view.h;

describe('vista previa flotante (v0.6/62)', () => {
    it('CAP11_F01_AC15 queda dentro de la ventana en las cuatro esquinas', () => {
        const c = { width: 100, height: 140 };
        for (const [left, top] of [[0, 0], [view.w - 100, 0], [0, view.h - 140], [view.w - 100, view.h - 140]]) {
            expect(inside(placePreview({ left, top, right: left + c.width, bottom: top + c.height, ...c }, size, view))).toBe(true);
        }
    });
    it('va a la derecha de la carta si cabe y a la izquierda si no', () => {
        expect(placePreview({ left: 100, top: 300, right: 200, bottom: 440, width: 100, height: 140 }, size, view).x).toBe(212);
        expect(placePreview({ left: 1100, top: 300, right: 1200, bottom: 440, width: 100, height: 140 }, size, view).x).toBe(888);
    });
});
