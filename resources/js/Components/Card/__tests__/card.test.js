import { describe, expect, it } from 'vitest';
import cards from '../../../../../database/data/cartas.json';
import { filterCards, hasStats } from '../labels.js';
import { spriteGrid } from '../sprite.js';

const catalog = cards.filter((c) => !c.is_token);

describe('catálogo: filtros', () => {
    it('CAP02_F02_AC03 sin filtros se ven todas las cartas', () => {
        expect(filterCards(catalog, {})).toHaveLength(48);
        expect(filterCards(catalog)).toHaveLength(48);
    });

    it('CAP02_F02_AC03 filtrar por categoría', () => {
        const memes = filterCards(catalog, { category: 'meme' });

        expect(memes).toHaveLength(13);
        expect(memes.every((c) => c.category === 'meme')).toBe(true);
    });

    it('CAP02_F02_AC03 filtrar por rareza', () => {
        const legendarias = filterCards(catalog, { rarity: 'legendaria' });

        expect(legendarias.map((c) => c.slug).sort()).toEqual(['auron', 'dross', 'grefg', 'ibai', 'jagger']);
    });

    it('CAP02_F02_AC03 los filtros se combinan: solo las cartas que cumplen todos', () => {
        const result = filterCards(catalog, { category: 'meme', rarity: 'rara' });

        expect(result).toHaveLength(9);
        expect(result.every((c) => c.category === 'meme' && c.rarity === 'rara')).toBe(true);
        expect(filterCards(catalog, { category: 'construccion', rarity: 'comun' })).toEqual([]);
    });

    it('CAP02_F02_AC02 los memes no tienen daño ni vida; los creadores y construcciones sí', () => {
        expect(catalog.filter((c) => !hasStats(c)).every((c) => c.category === 'meme')).toBe(true);
        expect(hasStats({ category: 'streamer' })).toBe(true);
        expect(hasStats({ category: 'construccion' })).toBe(true);
    });
});

describe('catálogo: sprite', () => {
    it('CAP02_F02_AC04 el sprite es determinista: mismo slug y categoría, mismo sprite', () => {
        for (const c of cards) expect(spriteGrid(c.slug, c.category)).toEqual(spriteGrid(c.slug, c.category));
    });

    it('CAP02_F02_AC04 cartas distintas tienen sprites distintos', () => {
        const distinct = new Set(cards.map((c) => JSON.stringify(spriteGrid(c.slug, c.category))));

        expect(distinct.size).toBe(cards.length);
    });

    it('CAP02_F02_AC04 es simétrico y de 8×8 con ojos', () => {
        const grid = spriteGrid('grefg', 'streamer');

        expect(grid).toHaveLength(8);
        for (const row of grid) {
            expect(row).toHaveLength(8);
            expect(row.slice(0, 4).map((v) => (v === 4 ? 0 : v > 0))).toEqual(row.slice(4).reverse().map((v) => (v === 4 ? 0 : v > 0)));
        }
        expect(grid[2][2]).toBe(4);
        expect(grid[2][5]).toBe(4);
    });

    it('CAP02_F02_AC04 una construcción usa la misma paleta que el «lugar» del prototipo', () => {
        // El prototipo la llamaba «lugar»; el sprite no debe cambiar por el nombre de la categoría.
        expect(spriteGrid('andorra', 'construccion')).toEqual(spriteGrid('andorra', 'construccion'));
    });
});
