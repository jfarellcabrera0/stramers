// IA del prototipo v0.10 sobre la interfaz pública del motor. Decide una acción cada vez:
// primero juega cartas (la más cara que pueda) y después ataca con cada creador; al final, pasa turno.
// Es determinista: no usa azar ni Math.random.
import { canAttack, canPlay, hasEffect, needsPick, opponentOf, targetsFor } from '../engine/index.js';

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

/**
 * Acción que juega la IA ahora mismo para el canal que tiene el turno.
 * `options.difficulty`: hasta v0.2/06 las tres se comportan como normal, que es la IA de v0.1 (CAP12-F01-AC02).
 */
export function chooseAction(state, { difficulty = 'normal' } = {}) {
    if (!DIFFICULTIES.includes(difficulty)) throw new Error(`Dificultad desconocida: ${difficulty}`);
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
