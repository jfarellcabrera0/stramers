import { describe, expect, it } from 'vitest';
import { turnHint } from '../describe.js';

const words = (text) => text.trim().split(/\s+/).filter(Boolean).length;

describe('pista del turno', () => {
    it('CAP21_F02_AC02 todas las pistas del turno tienen 8 palabras o menos', () => {
        const hints = [];
        for (const friend of [false, true]) {
            for (const compact of [false, true]) {
                const base = { over: false, mine: true, busy: false, friend, compact, sel: null, needed: 1, hasActions: true };
                hints.push(
                    turnHint({ ...base, mine: false }),
                    turnHint({ ...base, busy: true }),
                    turnHint({ ...base, sel: { type: 'hand', picks: [] }, needed: 1 }),
                    turnHint({ ...base, sel: { type: 'hand', picks: [7] }, needed: 2 }),
                    turnHint({ ...base, sel: { type: 'hand', picks: [] }, needed: 3 }),
                    turnHint({ ...base, sel: { type: 'unit' } }),
                    turnHint(base),
                    turnHint({ ...base, hasActions: false }),
                );
            }
        }

        expect(hints.length).toBeGreaterThan(0);
        for (const hint of hints) {
            expect(hint, hint).not.toBe('');
            expect(words(hint), hint).toBeLessThanOrEqual(8);
        }
    });

    it('CAP21_F02_AC02 sin acciones la pista dice que pases el turno y al terminar no hay pista', () => {
        const base = { over: false, mine: true, busy: false, friend: false, compact: false, sel: null, needed: 1, hasActions: false };

        expect(turnHint(base)).toContain('Pasa el turno');
        expect(turnHint({ ...base, over: true })).toBe('');
    });
});
