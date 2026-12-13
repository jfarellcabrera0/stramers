import { describe, expect, it } from 'vitest';
import cards from '../../../../../database/data/cartas.json';
import { PORTRAITS, portrait, portraitPaths } from '../portraits.js';

describe('retratos (v0.4/10, GAP-086)', () => {
    it('V0_4_10 retrato: los 52 slugs del catálogo tienen retrato propio', () => {
        expect(cards).toHaveLength(52);
        const sin = cards.filter((c) => !portrait(c.slug)).map((c) => c.slug);

        expect(sin).toEqual([]);
        expect(Object.keys(PORTRAITS).sort()).toEqual(cards.map((c) => c.slug).sort());
    });

    it('V0_4_10 retrato: cada retrato es de 24×24 y usa solo colores de la paleta', () => {
        for (const [slug, { colors, rows }] of Object.entries(PORTRAITS)) {
            expect(rows, slug).toHaveLength(24);
            for (const row of rows) expect(row, slug).toMatch(/^[0-9a-zA-Z.]{24}$/);
            for (const c of colors) expect(c, slug).toMatch(/^#[0-9a-f]{6}$/);
            const SYMBOLS = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            for (const ch of rows.join('').replace(/\./g, '')) expect(SYMBOLS.indexOf(ch), slug).toBeLessThan(colors.length);
        }
    });

    it('V0_4_10 retrato: las paletas no repiten color (la ruta se identifica por su color)', () => {
        for (const [slug, { colors }] of Object.entries(PORTRAITS)) expect(new Set(colors).size, slug).toBe(colors.length);
        for (const c of cards) {
            const fills = portraitPaths(c.slug).map((p) => p.fill);

            expect(new Set(fills).size, c.slug).toBe(fills.length);
        }
    });

    it('V0_4_10 retrato: cartas distintas tienen retratos distintos', () => {
        expect(new Set(Object.values(PORTRAITS).map((r) => r.rows.join(''))).size).toBe(52);
    });

    it('V0_4_10 retrato: las rutas cubren exactamente los píxeles del retrato', () => {
        for (const c of cards) {
            const filled = PORTRAITS[c.slug].rows.join('').replace(/\./g, '').length;
            const area = portraitPaths(c.slug)
                .flatMap((p) => [...p.d.matchAll(/M\d+ \d+h(\d+)v1/g)].map((m) => Number(m[1])))
                .reduce((a, b) => a + b, 0);

            expect(area, c.slug).toBe(filled);
        }
    });

    it('V0_4_10 retrato: un slug sin retrato no devuelve rutas (usa el respaldo)', () => {
        expect(portrait('carta-nueva')).toBeNull();
        expect(portraitPaths('carta-nueva')).toEqual([]);
    });

    it('V0_4_10 retrato: el módulo es compacto', () => {
        expect(JSON.stringify(PORTRAITS).length).toBeLessThan(70000);
    });
});
