// Mazo aleatorio con la composición del prototipo: 1 legendaria, 3 épicas, 9 raras y 7 comunes.
import { STAGE_ONLY } from './mechanics.js';
import { pickOne, shuffled, toSeed } from './rng.js';

/**
 * @param {Array} cards catálogo (formato de cartas.json)
 * @param {number|string|number[]} seed semilla del sorteo
 * @param {{stage?: boolean}} experiments sin `stage`, los escenarios nuevos no entran en el mazo (CAP19-F02-AC03)
 * @returns {string[]} 20 slugs
 */
export function buildRandomDeck(cards, seed, experiments = {}) {
    const rng = { rng: toSeed(seed) };
    const obtainable = cards.filter((d) => !d.is_token && (experiments.stage || !STAGE_ONLY.has(d.slug)));
    const isUnit = (d) => d.category !== 'meme';
    const pool = (rarity, unit) => obtainable.filter((d) => d.rarity === rarity && isUnit(d) === unit);
    const out = [];

    const pick = (list, n, maxCopies) => {
        const count = {};
        let guard = 0;
        while (list.length && n > 0 && guard++ < 500) {
            const d = pickOne(rng, list);
            if ((count[d.slug] || 0) >= maxCopies) continue;
            count[d.slug] = (count[d.slug] || 0) + 1;
            out.push(d.slug);
            n--;
        }
    };

    pick(pool('legendaria', true), 1, 1);
    pick(pool('epica', true), 2, 1);
    pick(pool('rara', true), 4, 2);
    pick(pool('comun', true), 6, 2);
    pick(pool('epica', false), 1, 1);
    pick(pool('rara', false), 5, 2);
    pick(pool('comun', false), 1, 2);

    // Si el catálogo no tiene cartas de alguna categoría y rareza (un administrador las ha cambiado), se completa
    // con cartas cualesquiera hasta las 20.
    pick(obtainable, 20 - out.length, 2);

    // Si sale media combo de IlloJuan, se completa cambiando un común por la otra mitad.
    const hasLmd = out.includes('lmd');
    const hasCamera = out.includes('camera');
    if (hasLmd !== hasCamera) {
        const i = out.findIndex((slug) => {
            const d = obtainable.find((x) => x.slug === slug);

            return d.rarity === 'comun' && isUnit(d);
        });
        if (i >= 0) out[i] = hasLmd ? 'camera' : 'lmd';
    }

    return shuffled(rng, out);
}
