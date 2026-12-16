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
// compartida, no en la mesa, y su efecto es el de `stage`. `scope`: `owner` (solo favorece a su dueño) o `both` (regla para los dos canales).
//  - heal: viewers que cura a un aliado herido al azar al empezar el turno de su dueño (Andorra, que además sustituye su coste).
//  - topAtkDamage: al empezar cada turno, daño al creador con más daño del canal que empieza (La caída de los influencers).
//  - bonusBits: bits extra al empezar el turno de su dueño (Colaboración con gran marca).
//  - duelBonus: daño extra a los dos creadores que se pegan en un ataque (La Velada del Año).
//  - memeDraw: cartas que roba su dueño la primera vez en cada turno que juega un meme (Reddit).
const STAGE_CARDS = {
    andorra: { cost: 2, isUnit: false, building: false, stage: { scope: 'owner', heal: 2 } },
    caida: { isUnit: false, building: false, stage: { scope: 'both', topAtkDamage: 1 } },
    colaboracion: { isUnit: false, building: false, stage: { scope: 'owner', bonusBits: 1 } },
    velada: { isUnit: false, building: false, stage: { scope: 'both', duelBonus: 1 } },
    reddit: { isUnit: false, building: false, stage: { scope: 'owner', memeDraw: 1 } },
};

// Andorra es el único lugar que se juega en la mesa con el experimento apagado. Los demás son escenarios y, apagado,
// se juegan como memes sin efecto (CAP19-F02-AC03).
const BOARD_PLACE = 'andorra';

/** Slugs de los escenarios que solo existen con el experimento encendido (todos los lugares salvo Andorra). */
export const STAGE_ONLY = new Set(Object.keys(STAGE_CARDS).filter((slug) => slug !== BOARD_PLACE));

/**
 * Convierte la lista de cartas del catálogo en el índice por slug que usa el motor.
 * `experiments.stage` activa los escenarios (CAP19). Una carta sin mecánica propia (por ejemplo, una creada desde administración) es una carta sin efecto.
 */
export function buildCardIndex(cards, experiments = {}) {
    const index = {};
    for (const card of cards) {
        const stage = experiments.stage ? STAGE_CARDS[card.slug] : null;
        const inertStage = !experiments.stage && card.slug !== BOARD_PLACE && !!STAGE_CARDS[card.slug];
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
            isUnit: card.category !== 'meme' && !inertStage, // creadores y lugares se quedan en la mesa
            building: card.category === 'lugar' && !inertStage,
            inert: inertStage, // escenario nuevo con el experimento apagado: no sale de efectos al azar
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
    // escenarios (STAGE_CARDS)
    'caida', 'colaboracion', 'velada', 'reddit',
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
