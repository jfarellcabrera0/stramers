import { describe, expect, it } from 'vitest';
import { cards } from '../../engine/__tests__/helpers.js';
import { buildReport } from '../report.js';

// `simulate` usa la semilla `seed + g` en cada partida: semillas consecutivas (1, 2, 3) comparten casi todas
// sus partidas y no validan nada. Por eso las semillas fijas van muy separadas entre sí (más que `games`).
const SEEDS = [1, 10000, 20000];
const GAMES = 4000;

/** Fallos de rango (OQ-013 opción A) de un catálogo: quien empieza 50–56 %, carta en mazo 44–56 %. */
function outOfRange(catalog, seed) {
    const r = buildReport(catalog, { games: GAMES, seed });
    const first = 100 * r.firstWinRate;
    const cardsOut = r.rows
        .map((c) => ({ slug: c.slug, rate: (100 * c.deckW) / c.deckG }))
        .filter((c) => c.rate < 44 || c.rate > 56);

    return { first, firstOut: first < 50 || first > 56, cardsOut };
}

describe('rangos de equilibrio', () => {
    it.each(SEEDS)('CAP12_F02_AC02 rangos: el catálogo sembrado queda dentro (semilla %i)', (seed) => {
        const { first, firstOut, cardsOut } = outOfRange(cards, seed);

        expect(firstOut, `quien empieza gana el ${first.toFixed(1)} %`).toBe(false);
        expect(cardsOut).toEqual([]);
    });

    it('CAP12_F02_AC02 rangos: el test se pone rojo si un valor se sale del rango', () => {
        const weak = cards.map((c) => (c.slug === 'grefg' ? { ...c, atk: 1, hp: 1 } : c));
        const strong = cards.map((c) => (c.slug === 'ibai' ? { ...c, cost: 1, atk: 14, hp: 14 } : c));

        expect(outOfRange(weak, 1).cardsOut.map((c) => c.slug)).toContain('grefg');
        expect(outOfRange(strong, 1).cardsOut.map((c) => c.slug)).toContain('ibai');
    });
});
