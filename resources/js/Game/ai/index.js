// IA del prototipo v0.10 sobre la interfaz pública del motor. Decide una acción cada vez:
// primero juega cartas (la más cara que pueda) y después ataca con cada creador; al final, pasa turno.
// Es determinista: todo el azar (solo el de Fácil) sale del generador sembrado del estado; nunca Math.random.
import { applyActionInPlace, canAttack, canPlay, cloneState, deriveSeed, hasEffect, legalActions, needsPick, opponentOf, targetsFor } from '../engine/index.js';
import { randInt, nextFloat, toSeed } from '../engine/rng.js';
import { stagePlayGain, stageValue } from './stage.js';

const score = (u) => u.atk * 2 + u.hp + (u.silenced ? 0 : 2) + (u.id === 'grefg' ? 20 : 0);
const byScore = (list) => list.slice().sort((a, b) => score(b) - score(a))[0];

/** Objetivos que elige la IA para una carta con objetivo (creadores o 'face'). */
function pickTargets(state, def, ch) {
    if (!needsPick(state, def, ch)) return [];
    const legal = targetsFor(state, def, ch);
    const units = legal.filter((x) => x !== 'face');
    const best = (list) => byScore(list);

    switch (def.id) {
        case 'jordi':
        case 'barbeq':
        case 'patentado':
            return [best(units.filter((u) => !u.building)) || units[0]];
        case 'horcus': {
            const killable = units.filter((u) => u.hp <= 2 && !u.immune);

            return [killable.length ? best(killable) : 'face'];
        }
        case 'piromancia': {
            const k = units.filter((u) => u.hp <= 2 && !u.immune).sort((a, b) => score(b) - score(a))[0];
            if (k && k.hp === 1) return [k, units.find((u) => u !== k && u.hp === 1 && !u.immune) || 'face'];
            if (k) return [k, k];

            return ['face', 'face'];
        }
        case 'lag':
            return [best(units.filter((u) => u.atk > 0 && !u.building)) || units[0]];
        default:
            return [best(units)];
    }
}

/** La mejor carta que jugar ahora: { index, targets (referencias) } o null. */
function choosePlay(state, ch) {
    const rival = opponentOf(state, ch);
    const options = [];

    ch.hand.forEach((card, index) => {
        if (!canPlay(state, ch, index)) return;
        const def = state.cards[card.id];
        const allies = ch.board.filter((u) => !u.building);
        if (def.stage && state.experiments?.stage) {
            // Escenario (CAP19-F04): solo si deja mejor la zona compartida de lo que está (echa el del rival si le perjudica).
            if (stagePlayGain(state, def.id, ch.index) > 0) options.push({ index, targets: [], cost: def.cost ?? 0 });

            return;
        }
        if (def.id === 'asmr' && !ch.board.some((u) => u.hp < u.maxHp)) return;
        if (def.id === 'podcast' && allies.length < 2) return;
        if (def.id === 'facturas' && rival.board.length < 2) return;
        if (def.id === 'raid' && ch.board.length > 2) return;
        if (def.id === 'politica' && ch.hand.length > 6) return;
        if (def.id === 'jagger' && rival.board.reduce((n, u) => n + score(u), 0) < ch.board.reduce((n, u) => n + score(u), 0)) return;
        if (def.id === 'twitch') {
            // Solo se juega si los 3 bits extra desbloquean otra carta de la mano.
            const unlocks = ch.hand.some((x, i) => i !== index && state.cards[x.id].cost > ch.bits && state.cards[x.id].cost <= ch.bits - 1 + 3);
            if (unlocks) options.push({ index, targets: [], cost: 99 });

            return;
        }
        options.push({ index, targets: pickTargets(state, def, ch), cost: def.cost });
    });

    options.sort((a, b) => b.cost - a.cost);

    return options[0] || null;
}

/** A quién ataca un creador: los viewers si rematan, TheGrefg si está en mesa o el mejor intercambio. */
function chooseAttackTarget(state, unit) {
    const rival = opponentOf(state, state.channels[state.cur]);
    const a = unit.atk;
    if (rival.viewers <= a) return 'face';
    const grefg = rival.board.find((t) => hasEffect(t, 'grefg') && !t.immune);
    if (grefg) return grefg;
    const candidates = rival.board.filter((t) => !t.immune && !(hasEffect(t, 'tonachot') && a >= 3));
    const good = candidates
        .filter((t) => t.hp <= a && (t.atk < unit.hp || score(t) > score(unit)))
        .sort((x, y) => score(y) - score(x));

    return good.length ? good[0] : 'face';
}

const targetId = (t) => (t === 'face' ? 'face' : t?.uid);

/** Dificultades válidas (GLOSSARY). Contrato compartido con el servidor y la simulación. */
export const DIFFICULTIES = ['easy', 'normal', 'hard'];

/** Probabilidad de que Fácil juegue una acción legal al azar en vez de como Normal (OQ-012). */
const EASY_RANDOM_RATE = 0.5;

/** Pesos de la evaluación de Difícil, ajustados con simulaciones (CAP12-F01-AC03). */
const HARD_WEIGHTS = { viewers: 1, board: 2, card: 1, cardCost: 1, unspentBit: 1 };

/** Cuánto vale la mesa para el canal `index` (viewers, creadores y cartas en mano); alto es mejor. */
function evaluate(state, index) {
    const me = state.channels[index];
    const rival = state.channels[1 - index];
    if (state.over) return state.over === 'draw' ? 0 : (state.over === 'win') === (index === 0) ? 1e6 : -1e6;
    // De la mano rival solo se cuenta cuántas cartas hay (es público); de la propia, también su coste.
    const side = (ch) =>
        ch.viewers * HARD_WEIGHTS.viewers +
        ch.board.reduce((n, u) => n + (u.building ? score(u) * 0.5 : score(u)) * HARD_WEIGHTS.board, 0) +
        ch.hand.reduce((n, c) => n + HARD_WEIGHTS.card + (ch === me ? state.cards[c.id].cost * HARD_WEIGHTS.cardCost : 0), 0) -
        (ch === me ? ch.bits * HARD_WEIGHTS.unspentBit : 0);

    const stage = state.experiments?.stage ? stageValue(state, state.stage, index) : 0;

    return side(me) - side(rival) + stage;
}

/** Difícil: prueba cada acción legal (y termina el turno como Normal) y elige la que deja mejor la mesa (OQ-012). */
function chooseHard(state) {
    const index = state.cur;
    const fallback = chooseNormal(state);
    const key = (a) => JSON.stringify(a);
    let best = fallback;
    let bestValue = -Infinity;

    for (const action of legalActions(state)) {
        let value;
        if (action.type === 'endTurn') {
            value = evaluate(state, index);
        } else {
            const probe = cloneState(state);
            // El generador del ensayo se desvía (los 128 bits) para no adelantar el azar real de la partida (GAP-024).
            probe.rng = toSeed(deriveSeed(probe.rng, 3));
            applyActionInPlace(probe, action);
            // Tras la acción probada se termina el turno como Normal y se mira cómo queda la mesa.
            for (let guard = 0; guard < 40 && !probe.over && probe.cur === index; guard++) {
                const next = chooseNormal(probe);
                if (next.type === 'endTurn') break;
                applyActionInPlace(probe, next);
            }
            value = evaluate(probe, index);
        }
        // A igualdad de valor gana la acción de Normal.
        if (value > bestValue || (value === bestValue && key(action) === key(fallback))) {
            best = action;
            bestValue = value;
        }
    }

    return best;
}

/** Fácil: la mitad de las veces una acción legal al azar (RNG del estado); si no, como Normal. */
function chooseEasy(state) {
    if (nextFloat(state) < EASY_RANDOM_RATE) {
        const actions = legalActions(state);

        return actions[randInt(state, actions.length)];
    }

    return chooseNormal(state);
}

/** Acción que juega la IA de v0.1 (Normal) para el canal que tiene el turno. */
function chooseNormal(state) {
    const ch = state.channels[state.cur];

    // Primero las cartas; en cuanto se ha atacado, ya no se juegan más (como en el prototipo).
    if (ch.attacks === 0) {
        const play = choosePlay(state, ch);
        if (play) {
            const targets = play.targets.map(targetId);
            const legal = targets.every((t) => t !== undefined) && canPlay(state, ch, play.index);
            if (legal) return { type: 'play', handIndex: play.index, targets };
        }
    }

    for (const unit of ch.board) {
        if (canAttack(state, unit)) return { type: 'attack', attacker: unit.uid, target: targetId(chooseAttackTarget(state, unit)) };
    }

    return { type: 'endTurn' };
}

/**
 * Acción que juega la IA ahora mismo para el canal que tiene el turno.
 * `options.difficulty`: normal es la IA de v0.1 (CAP12-F01-AC02); fácil y difícil, CAP12-F01-AC03.
 * Fácil avanza el generador `state.rng`; con la misma semilla la partida es la misma.
 */
export function chooseAction(state, { difficulty = 'normal' } = {}) {
    if (!DIFFICULTIES.includes(difficulty)) throw new Error(`Dificultad desconocida: ${difficulty}`);
    if (difficulty === 'easy') return chooseEasy(state);
    if (difficulty === 'hard') return chooseHard(state);

    return chooseNormal(state);
}
