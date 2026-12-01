// Azar con semilla: ChaCha20 (RFC 8439) en JavaScript puro, con la semilla de 128 bits como clave. Es un generador
// criptográfico: aunque un jugador vea muchas salidas del azar (partida entre dos personas) no puede recuperar la
// semilla ni, con ella, el orden de los mazos ni la mano del rival (GAP-041, obligación de GAP-032).
//
// El estado del generador vive dentro del estado de la partida (`state.rng`, serializable en JSON, 6 enteros sin signo
// de 32 bits): [k0, k1, k2, k3, bloque, posición]. La clave de 256 bits es la semilla de 128 bits repetida dos veces
// (la entropía es la de la semilla); el nonce es cero y el contador es `bloque`. Cada bloque da 16 palabras de 32
// bits y `posición` es la siguiente por consumir. Clonar el estado clona el azar y la partida es reproducible.
// Es JavaScript puro y no `node:crypto` porque el motor también corre en el navegador (ADR-0002) y porque crear un
// cifrador de `node:crypto` por salida es mucho más lento en las simulaciones de miles de partidas. El test de
// `rng.test.js` comprueba el bloque contra el vector de la RFC 8439 y contra `node:crypto`.
// Ni el motor ni la IA usan Math.random.

const WORDS_PER_BLOCK = 16;
const isWord = (w) => Number.isInteger(w) && w >= 0 && w < 2 ** 32;
const rotl = (v, n) => (v << n) | (v >>> (32 - n));

/** Bloque de ChaCha20 (20 rondas): 16 palabras. `key` son 8 palabras; `nonce`, 3 (cero por omisión). */
export function chachaBlock(key, counter, nonce = [0, 0, 0]) {
    const init = [0x61707865, 0x3320646e, 0x79622d32, 0x6b206574, ...key, counter >>> 0, ...nonce];
    const x = Int32Array.from(init);
    const qr = (a, b, c, d) => {
        x[a] = (x[a] + x[b]) | 0; x[d] = rotl(x[d] ^ x[a], 16);
        x[c] = (x[c] + x[d]) | 0; x[b] = rotl(x[b] ^ x[c], 12);
        x[a] = (x[a] + x[b]) | 0; x[d] = rotl(x[d] ^ x[a], 8);
        x[c] = (x[c] + x[d]) | 0; x[b] = rotl(x[b] ^ x[c], 7);
    };
    for (let i = 0; i < 10; i++) {
        qr(0, 4, 8, 12); qr(1, 5, 9, 13); qr(2, 6, 10, 14); qr(3, 7, 11, 15);
        qr(0, 5, 10, 15); qr(1, 6, 11, 12); qr(2, 7, 8, 13); qr(3, 4, 9, 14);
    }

    return Uint32Array.from(x, (v, i) => (v + init[i]) >>> 0);
}

const keyOf = (seed4) => [...seed4, ...seed4];

// Último bloque calculado: el estado se consume de uno en uno, así que casi siempre acierta. Se identifica por el
// array del estado, la clave y el contador, de modo que un estado clonado o restaurado recalcula el bloque.
let cache = { rng: null, key: '', block: -1, words: null };

function blockFor(r) {
    // Un estado de otro generador (por ejemplo, los 4 enteros de sfc32) no se interpreta en silencio: sería azar roto.
    if (!Array.isArray(r) || r.length !== 6 || !r.every(isWord) || r[5] >= WORDS_PER_BLOCK) {
        throw new Error('Estado del azar no válido: se esperan 6 enteros de 32 bits [clave x4, bloque, posición].');
    }
    const key = `${r[0]},${r[1]},${r[2]},${r[3]}`;
    if (cache.rng !== r || cache.key !== key || cache.block !== r[4]) {
        cache = { rng: r, key, block: r[4], words: chachaBlock(keyOf(r.slice(0, 4)), r[4]) };
    }

    return cache.words;
}

/** Siguiente número en [0, 1). Avanza el generador de `holder.rng` (array de 6 enteros de 32 bits, se modifica en sitio). */
export function nextFloat(holder) {
    const r = holder.rng;
    const word = blockFor(r)[r[5]];
    r[5]++;
    if (r[5] === WORDS_PER_BLOCK) {
        r[5] = 0;
        r[4] = (r[4] + 1) >>> 0;
    }

    return word / 4294967296;
}

/** Entero en [0, n). */
export const randInt = (holder, n) => Math.floor(nextFloat(holder) * n);

/** Un elemento al azar. */
export const pickOne = (holder, list) => list[randInt(holder, list.length)];

/** Baraja (Fisher-Yates) una copia de la lista. */
export function shuffled(holder, list) {
    const out = list.slice();
    for (let i = out.length - 1; i > 0; i--) {
        const j = randInt(holder, i + 1);
        [out[i], out[j]] = [out[j], out[i]];
    }

    return out;
}

/** splitmix32: expande un entero pequeño a una secuencia de enteros de 32 bits. */
function splitmix32(seed) {
    let a = seed | 0;

    return () => {
        a = (a + 0x9e3779b9) | 0;
        let t = a ^ (a >>> 16);
        t = Math.imul(t, 0x21f0aaad);
        t ^= t >>> 15;
        t = Math.imul(t, 0x735a2d97);
        t ^= t >>> 15;

        return t >>> 0;
    };
}

/**
 * Normaliza una semilla a 4 enteros sin signo de 32 bits (copia nueva). Acepta:
 * - 32 caracteres hexadecimales (la semilla del servidor, 128 bits);
 * - un array de 4 enteros de 32 bits;
 * - el estado del generador (6 enteros: se toma la clave), para derivar semillas de un estado en marcha;
 * - un entero pequeño (simulación y tests), que se expande de forma determinista.
 * Cualquier otra cosa lanza un error: no se convierte en silencio.
 */
export function seedWords(seed) {
    if (typeof seed === 'string' && /^[0-9a-fA-F]{32}$/.test(seed)) {
        return [0, 8, 16, 24].map((i) => parseInt(seed.slice(i, i + 8), 16));
    }
    if (Array.isArray(seed) && (seed.length === 4 || seed.length === 6) && seed.every(isWord)) return seed.slice(0, 4);
    if (Number.isSafeInteger(seed) && seed >= 0) {
        const next = splitmix32(seed >>> 0);
        const words = [next(), next(), next(), next()];
        words[3] = (words[3] ^ Math.floor(seed / 2 ** 32)) >>> 0;

        return words;
    }
    throw new Error('Semilla no válida: se espera un entero pequeño, 4 enteros de 32 bits o 32 caracteres hexadecimales.');
}

/**
 * Semilla de 128 bits derivada de otra y de una etiqueta (por ejemplo, la del mazo de la IA): las 4 primeras palabras
 * del bloque de ChaCha20 con esa clave y un contador reservado (2^31 + etiqueta), fuera del rango que usa el azar de la partida.
 */
export function deriveSeed(seed, label) {
    // Si recibe el estado del generador (6 enteros), el punto de la secuencia en que está entra como nonce.
    const nonce = Array.isArray(seed) && seed.length === 6 ? [seed[4], seed[5], 0] : [0, 0, 0];

    return Array.from(chachaBlock(keyOf(seedWords(seed)), (0x80000000 + label) >>> 0, nonce).subarray(0, 4));
}

/** Estado inicial del generador para una semilla (ver `seedWords`): clave, bloque 0, posición 0. */
export const toSeed = (seed) => [...seedWords(seed), 0, 0];
