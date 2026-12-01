import { describe, expect, it } from 'vitest';
import { buildRandomDeck, createMatch } from '../index.js';
import { createDecipheriv } from 'node:crypto';
import { chachaBlock, deriveSeed, nextFloat, randInt, seedWords, shuffled, toSeed } from '../rng.js';
import { cards, PLAIN_DECK } from './helpers.js';

const HEX = '0123456789abcdef0123456789abcdef';
const draw = (seed, n) => {
    const holder = { rng: toSeed(seed) };

    return Array.from({ length: n }, () => nextFloat(holder));
};

describe('Azar de 128 bits (CAP11-F01-AC14)', () => {
    // GAP-041: generador criptográfico (ChaCha20, RFC 8439), no el sfc32 de v0.2.1/01.
    it('CAP11_F01_AC14 el bloque de ChaCha20 coincide con el vector de la RFC 8439 y con node:crypto', () => {
        const key = Array.from({ length: 8 }, (_, i) => ((4 * i) | ((4 * i + 1) << 8) | ((4 * i + 2) << 16) | ((4 * i + 3) << 24)) >>> 0);
        const rfc = chachaBlock(key, 1, [0x09000000, 0x4a000000, 0]);
        expect(Array.from(rfc.subarray(0, 4)).map((w) => w.toString(16))).toEqual(['e4e7f110', '15593bd1', '1fdd0f50', 'c47120a3']);
        const keyBytes = Buffer.alloc(32);
        key.forEach((w, i) => keyBytes.writeUInt32LE(w, 4 * i));
        const iv = Buffer.alloc(16); // contador de 32 bits y nonce de 96 bits, little-endian
        iv.writeUInt32LE(7, 0);
        const stream = createDecipheriv('chacha20', keyBytes, iv).update(Buffer.alloc(64));
        expect(Array.from(chachaBlock(key, 7))).toEqual(Array.from({ length: 16 }, (_, i) => stream.readUInt32LE(4 * i)));
    });

    it('CAP11_F01_AC14 nextFloat consume el flujo de ChaCha20: 32 salidas = bloque 0 y bloque 1 dividido entre 2^32, y el bloque avanza', () => {
        const key = seedWords(HEX);
        const full = [...key, ...key];
        const expected = [...chachaBlock(full, 0), ...chachaBlock(full, 1)].map((w) => w / 2 ** 32);
        const holder = { rng: toSeed(HEX) };
        const got = [];
        for (let i = 0; i < 32; i++) {
            got.push(nextFloat(holder));
            if (i === 15) expect(holder.rng.slice(4)).toEqual([1, 0]);
        }
        expect(got).toEqual(expected);
        expect(holder.rng.slice(4)).toEqual([2, 0]);
    });

    it('CAP11_F01_AC14 un estado del azar que no son 6 enteros válidos lanza un error en lugar de dar NaN (p. ej. el de sfc32)', () => {
        for (const bad of [[1, 2, 3, 4], [1, 2, 3, 4, 0, 16], [1, 2, 3, 4, 0, -1], 123456, null, [1, 2, 3, 4, 0, 1.5]]) {
            expect(() => nextFloat({ rng: bad }), JSON.stringify(bad)).toThrow(/Estado del azar/);
        }
    });

    it('CAP11_F01_AC14 un estado clonado o restaurado desde JSON continúa la misma secuencia (el ensayo de la IA Difícil)', () => {
        const holder = { rng: toSeed(HEX) };
        for (let i = 0; i < 37; i++) nextFloat(holder);
        const copy = { rng: JSON.parse(JSON.stringify(holder.rng)) };
        const a = Array.from({ length: 40 }, () => randInt(holder, 1000));
        const b = Array.from({ length: 40 }, () => randInt(copy, 1000));
        expect(b).toEqual(a);
        expect(shuffled({ rng: toSeed(5) }, [1, 2, 3, 4, 5, 6])).toEqual(shuffled({ rng: toSeed(5) }, [1, 2, 3, 4, 5, 6]));
    });

    it('CAP11_F01_AC14 el estado del generador son 6 enteros sin signo de 32 bits (clave de 128 bits, bloque y posición), serializables en JSON', () => {
        const state = createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: HEX });
        expect(state.rng).toHaveLength(6);
        expect(state.rng.slice(0, 4)).toEqual(seedWords(HEX));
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
        const moved = { rng: toSeed(real) };
        nextFloat(moved);
        expect(deriveSeed(moved.rng, 3)).not.toEqual(deriveSeed(real, 3));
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
