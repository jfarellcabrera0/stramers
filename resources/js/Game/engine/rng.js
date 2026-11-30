// Azar con semilla (sfc32, 128 bits de estado). El estado del generador vive dentro del estado de la partida
// (state.rng: 4 enteros sin signo de 32 bits, serializable en JSON), así que clonar el estado clona también el azar
// y la partida es reproducible. Ni el motor ni la IA usan Math.random. Sustituye a mulberry32 (GAP-015, GAP-032).
// sfc32 no es criptográfico: la protección de la información oculta es que la semilla tiene 128 bits, la elige el
// servidor con un CSPRNG y no sale de él (GAP-015, GAP-032).
// Es una variante de sfc32: el contador se suma a la salida después de incrementarse (no es el sfc32 canónico, que
// suma el contador sin incrementar antes). Se deja así: la calidad estadística es la misma y las fixtures dependen de ella.

const WARMUP = 12;

/** Siguiente número en [0, 1). Avanza el generador de `holder.rng` (array de 4 enteros de 32 bits, se modifica en sitio). */
export function nextFloat(holder) {
    const r = holder.rng;
    let [a, b, c, d] = r;
    let t = (a + b) | 0;
    a = b ^ (b >>> 9);
    b = (c + (c << 3)) | 0;
    c = (c << 21) | (c >>> 11);
    d = (d + 1) | 0;
    t = (t + d) | 0;
    c = (c + t) | 0;
    r[0] = a >>> 0;
    r[1] = b >>> 0;
    r[2] = c >>> 0;
    r[3] = d >>> 0;

    return (t >>> 0) / 4294967296;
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

/** Descarta las primeras salidas para que semillas parecidas no den arranques parecidos. */
function warmed(words) {
    const holder = { rng: words };
    for (let i = 0; i < WARMUP; i++) nextFloat(holder);

    return holder.rng;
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

const isWord = (w) => Number.isInteger(w) && w >= 0 && w < 2 ** 32;

/**
 * Normaliza una semilla a 4 enteros sin signo de 32 bits (copia nueva). Acepta:
 * - 32 caracteres hexadecimales (la semilla del servidor, 128 bits);
 * - un array de 4 enteros de 32 bits;
 * - un entero pequeño (simulación y tests), que se expande de forma determinista.
 * Cualquier otra cosa lanza un error: no se convierte en silencio.
 */
export function seedWords(seed) {
    if (typeof seed === 'string' && /^[0-9a-fA-F]{32}$/.test(seed)) {
        return [0, 8, 16, 24].map((i) => parseInt(seed.slice(i, i + 8), 16));
    }
    if (Array.isArray(seed) && seed.length === 4 && seed.every(isWord)) return seed.slice();
    if (Number.isSafeInteger(seed) && seed >= 0) {
        const next = splitmix32(seed >>> 0);
        const words = [next(), next(), next(), next()];
        words[3] = (words[3] ^ Math.floor(seed / 2 ** 32)) >>> 0;

        return warmed(words);
    }
    throw new Error('Semilla no válida: se espera un entero pequeño, 4 enteros de 32 bits o 32 caracteres hexadecimales.');
}

/** Semilla de 128 bits derivada de otra y de una etiqueta (por ejemplo, la del mazo de la IA). */
export function deriveSeed(seed, label) {
    const words = seedWords(seed);
    words[0] = (words[0] ^ Math.imul(label + 1, 0x9e3779b9)) >>> 0;

    return warmed(words);
}

/** Estado inicial del generador para una semilla (ver `seedWords`). */
export const toSeed = (seed) => warmed(seedWords(seed));
