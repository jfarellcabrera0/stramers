// Azar con semilla (mulberry32). El estado del generador vive dentro del estado de la partida
// (state.rng), así que clonar el estado clona también el azar y la partida es reproducible.
// Ni el motor ni la IA usan Math.random.

/** Siguiente número en [0, 1). Avanza el generador de `holder.rng`. */
export function nextFloat(holder) {
    holder.rng = (holder.rng + 0x6d2b79f5) >>> 0;
    let t = holder.rng;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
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

/** Normaliza una semilla a entero sin signo de 32 bits. */
export const toSeed = (seed) => Number(seed) >>> 0;
