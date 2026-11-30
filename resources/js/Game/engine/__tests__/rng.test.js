import { describe, expect, it } from 'vitest';
import { buildRandomDeck, createMatch } from '../index.js';
import { deriveSeed, nextFloat, seedWords } from '../rng.js';
import { cards, PLAIN_DECK } from './helpers.js';

const HEX = '0123456789abcdef0123456789abcdef';
const draw = (seed, n) => {
    const holder = { rng: seedWords(seed) };

    return Array.from({ length: n }, () => nextFloat(holder));
};

describe('Azar de 128 bits (CAP11-F01-AC14)', () => {
    it('CAP11_F01_AC14 el estado del generador son 4 enteros sin signo de 32 bits, serializables en JSON', () => {
        const state = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: HEX });
        expect(state.rng).toHaveLength(4);
        for (const word of state.rng) {
            expect(Number.isInteger(word) && word >= 0 && word < 2 ** 32).toBe(true);
        }
        expect(JSON.parse(JSON.stringify(state.rng))).toEqual(state.rng);
        expect(seedWords(HEX)).toEqual([0x01234567, 0x89abcdef, 0x01234567, 0x89abcdef]);
    });

    it('CAP11_F01_AC14 es determinista: la misma semilla da la misma secuencia y otra distinta, otra', () => {
        expect(draw(HEX, 50)).toEqual(draw(HEX, 50));
        expect(draw(HEX, 5)).not.toEqual(draw('0123456789abcdef0123456789abcdee', 5));
        for (const x of draw(HEX, 2000)) expect(x >= 0 && x < 1).toBe(true);
    });

    it('CAP11_F01_AC14 cada uno de los 128 bits de la semilla cambia la secuencia (no se descarta ninguno)', () => {
        const base = draw(HEX, 8);
        for (let bit = 0; bit < 128; bit++) {
            const words = seedWords(HEX);
            words[bit >> 5] = (words[bit >> 5] ^ (1 << (bit & 31))) >>> 0;
            expect(draw(words, 8), `bit ${bit}`).not.toEqual(base);
        }
    });

    it('CAP11_F01_AC14 los 128 bits de la semilla hex llegan al estado del azar de createMatch (bit a bit)', () => {
        const rngOf = (seed) => createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed }).rng.join(',');
        const base = rngOf(HEX);
        const seen = new Set([base]);
        for (let bit = 0; bit < 128; bit++) {
            const words = seedWords(HEX);
            words[bit >> 5] = (words[bit >> 5] ^ (1 << (bit & 31))) >>> 0;
            const hex = words.map((w) => w.toString(16).padStart(8, '0')).join('');
            const rng = rngOf(hex);
            expect(rng, `bit ${bit}`).not.toBe(base);
            seen.add(rng);
        }
        expect(seen.size).toBe(129);
    });

    it('CAP11_F01_AC14 el azar del ensayo de la IA Difícil (deriveSeed con etiqueta 3) no repite las salidas del azar real', () => {
        const real = seedWords(HEX);
        const probe = deriveSeed(real, 3);
        const a = draw(real, 40);
        const b = draw(probe, 40);
        for (let i = 0; i < 40; i++) expect(b[i], `salida ${i}`).not.toBe(a[i]);
        expect(b.filter((x, i) => x === a[i + 1] || x === a[i + 2])).toEqual([]);
    });

    it('CAP11_F01_AC14 las semillas enteras pequeñas se expanden de forma determinista a 128 bits y son distintas entre sí', () => {
        expect(seedWords(7)).toEqual(seedWords(7));
        expect(new Set(Array.from({ length: 1000 }, (_, i) => seedWords(i + 1).join(','))).size).toBe(1000);
        // La expansión rellena los 4 enteros (no deja la parte alta a cero).
        expect(seedWords(1).filter((w) => w !== 0).length).toBeGreaterThanOrEqual(3);
    });

    it('CAP11_F01_AC14 rechaza semillas que no son un entero pequeño, 4 enteros ni 32 caracteres hexadecimales', () => {
        for (const bad of ['', 'abc', HEX.slice(1), `${HEX}0`, 'g'.repeat(32), -1, 1.5, NaN, null, undefined, [1, 2, 3], [1, 2, 3, 2 ** 32]]) {
            expect(() => seedWords(bad), String(bad)).toThrow();
        }
    });

    it('CAP11_F01_AC14 los mazos y la partida salen de la semilla de 128 bits: misma semilla, mismo estado inicial', () => {
        const make = (seed) => createMatch({ cards, playerDeck: buildRandomDeck(cards, deriveSeed(seed, 1)), aiDeck: buildRandomDeck(cards, deriveSeed(seed, 2)), seed });
        expect(make(HEX)).toEqual(make(HEX));
        expect(make(HEX).channels[1].deckIds).not.toEqual(make('fedcba9876543210fedcba9876543210').channels[1].deckIds);
    });

    it('CAP11_F01_AC14 deriveSeed da semillas de 128 bits distintas por etiqueta y distintas de la padre', () => {
        const a = deriveSeed(HEX, 1);
        const b = deriveSeed(HEX, 2);
        expect(a).toHaveLength(4);
        expect(a).not.toEqual(b);
        expect(a).not.toEqual(seedWords(HEX));
        expect(deriveSeed(HEX, 1)).toEqual(a);
    });
});
