// Mecánicas de cada carta, identificadas por su slug (CAP08-F01-AC05).
// Los datos de la carta (coste, daño, vida, categoría, rareza y texto) vienen del catálogo; aquí solo
// está lo que el catálogo no guarda: a qué objetivos apunta una carta y la evasión.
//
// target: enemy | ally | enemyWeak (rival con 3 o menos de daño) | enemyAny (rival o sus viewers).
// optional: se puede jugar aunque no haya objetivos. picks: cuántos objetivos pide (por defecto 1).
export const MECHANICS = {
    xokas: { target: 'enemy', optional: true },
    chusom: { evade: 50 },
    jordi: { target: 'ally', optional: true },
    suckway: { target: 'enemy' },
    dalas: { target: 'enemyWeak', optional: true },
    alexel: { evade: 25 },
    horcus: { target: 'enemyAny' },
    patentado: { target: 'ally' },
    lag: { target: 'enemy' },
    polimorf: { target: 'enemy' },
    barbeq: { target: 'ally', optional: true },
    callate: { target: 'enemy' },
    piromancia: { target: 'enemyAny', picks: 2 },
};

/**
 * Convierte la lista de cartas del catálogo en el índice por slug que usa el motor.
 * Una carta sin mecánica propia (por ejemplo, una creada desde administración) es una carta sin efecto.
 */
export function buildCardIndex(cards) {
    const index = {};
    for (const card of cards) {
        index[card.slug] = Object.freeze({
            id: card.slug,
            name: card.name,
            category: card.category,
            rarity: card.rarity,
            cost: card.cost,
            atk: card.atk,
            hp: card.hp,
            text: card.text ?? '',
            token: !!card.is_token,
            isUnit: card.category !== 'meme', // creadores y construcciones se quedan en la mesa
            building: card.category === 'construccion',
            ...MECHANICS[card.slug],
        });
    }

    return Object.freeze(index);
}
