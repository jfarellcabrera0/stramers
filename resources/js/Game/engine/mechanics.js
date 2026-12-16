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

// Escenarios del experimento (CAP19, OQ-022). Con el interruptor encendido estas cartas se juegan en la zona de escenario
// compartida, no en la mesa, y sustituyen su coste y su efecto. `stage.heal`: viewers que cura a un aliado herido al azar.
const STAGE_CARDS = {
    andorra: { cost: 2, isUnit: false, building: false, stage: { scope: 'owner', heal: 2 } },
};

/**
 * Convierte la lista de cartas del catálogo en el índice por slug que usa el motor.
 * `experiments.stage` activa los escenarios (CAP19). Una carta sin mecánica propia (por ejemplo, una creada desde administración) es una carta sin efecto.
 */
export function buildCardIndex(cards, experiments = {}) {
    const index = {};
    for (const card of cards) {
        const stage = experiments.stage ? STAGE_CARDS[card.slug] : null;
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
            ...stage,
        });
    }

    return Object.freeze(index);
}

// Slugs con comportamiento propio programado en el motor: al entrar (effects.js), memes (effects.js) y los
// pasivos de las reglas (rules.js y core.js). Una carta del catálogo con texto y sin su slug aquí se juega
// como una carta sin efecto: no rompe la partida, pero el motor avisa para que se programe (OQ-007).
const PROGRAMMED = new Set([
    // al entrar
    'jagger', 'ibai', 'dross', 'xokas', 'willy', 'lmd', 'camera', 'jordi', 'barbeq', 'dalas', 'millor', 'horcus', 'mixwell',
    'paracetamor', 'shylily', 'esport',
    // memes
    'politica', 'suckway', 'asmr', 'patentado', 'impuestos', 'lag', 'raid', 'facturas', 'twitch', 'podcast', 'polimorf',
    'callate', 'piromancia',
    // pasivos
    'pionera', 'momo', 'lucille', 'knekro', 'tonachot', 'andorra', 'grefg', 'auron',
    // evasión (MECHANICS)
    'chusom', 'alexel',
]);

// Cartas cuyo texto es solo ambientación o dice cómo aparecen, sin efecto propio.
const TEXT_ONLY = new Set(['tonacho', 'golem', 'roedor', 'espectador', 'illojuan']);

/** Slugs del catálogo con texto que el motor no sabe ejecutar (para avisar al administrador). */
export function unprogrammedSlugs(cards) {
    return cards
        .filter((c) => (c.text ?? '').trim() !== '' && !PROGRAMMED.has(c.slug) && !TEXT_ONLY.has(c.slug))
        .map((c) => c.slug);
}
