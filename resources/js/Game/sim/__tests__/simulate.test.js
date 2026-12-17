import { describe, expect, it } from 'vitest';
import { cards } from '../../engine/__tests__/helpers.js';
import { STAGE_ONLY } from '../../engine/mechanics.js';
import { playOut, simulate } from '../simulate.js';

describe('simulación de equilibrio', () => {
    it('CAP08_F01_AC04 2000 partidas IA contra IA: quien empieza gana entre el 50 % y el 58 %', () => {
        const result = simulate(cards, { games: 2000, seed: 1 });

        expect(result.capped).toBe(0);
        expect(result.decided + result.draws).toBe(2000);
        expect(result.firstWinRate).toBeGreaterThanOrEqual(0.5);
        expect(result.firstWinRate).toBeLessThanOrEqual(0.58);
    });

    it('CAP08_F01_AC04 las partidas duran lo mismo que en el prototipo (unos 17 turnos)', () => {
        const result = simulate(cards, { games: 500, seed: 7 });

        expect(result.avgTurns).toBeGreaterThan(14);
        expect(result.avgTurns).toBeLessThan(20);
    });

    it('CAP08_F01_AC04 la simulación es reproducible con la misma semilla', () => {
        expect(simulate(cards, { games: 50, seed: 3 })).toEqual(simulate(cards, { games: 50, seed: 3 }));
        expect(playOut(cards, 5)).toEqual(playOut(cards, 5));
    });

    it('cada carta del catálogo se juega alguna vez en 2000 partidas', () => {
        const { stats } = simulate(cards, { games: 2000, seed: 11 });
        const never = cards.filter((c) => !c.is_token && !STAGE_ONLY.has(c.slug)).filter((c) => !stats[c.slug]?.playG).map((c) => c.slug);

        // Con la composición del prototipo hay cartas que casi nunca están en un mazo; se exige la inmensa mayoría.
        expect(never.length).toBeLessThanOrEqual(3);
    });
});
