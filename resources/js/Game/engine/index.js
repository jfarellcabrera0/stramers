// Interfaz pública del motor de combate (ADR-0002). JavaScript puro: sin DOM, sin temporizadores,
// sin Math.random ni Date.
//
//   createMatch({ cards, decks, humans, seed })       -> state (humans: canales de personas; por omisión [0]; también { playerDeck, aiDeck })
//   legalActions(state)                               -> acciones posibles del canal que tiene el turno
//   applyAction(state, action)                        -> { state, events }
//
// Acciones: { type: 'play', handIndex, targets }, { type: 'attack', attacker, target } y { type: 'endTurn' }.
// Los objetivos son uid de creadores o 'face' (los viewers del rival). Los events son lo que la interfaz
// anima y lo que el chat del directo comenta. Cada evento lleva `type` y estos datos (channel = 0 o 1):
//   turnStart {channel, turn} · draw {channel, card, source} · burn {channel, card} · fatigue {channel, amount}
//   play {channel, card, category} · cast {channel, card} · enter {channel, uid, card}
//   attack {channel, attacker, target, damage} · damage {target: uid | 'face', channel?, amount, source, attacker?}
//   heal {target: uid | 'face', channel?, amount} · buff {uid, atk, hp, quiet} · silence {uid} · destroy {uid}
//   immune {uid} · evade {uid} · death {channel, uid, card, token} · bits {channel, amount}
//   comeback {channel} · combo {channel} · gacha {channel, roll} · record {channel, uid, turns}
//   effect {channel, card, ...} (efectos con texto propio) · lowViewers {channel} · over {result, reason}
// Los eventos de la primera jugada están en state.initialEvents.
import { findUnit, opponentOf } from './core.js';
import { attack, canAttack, canPlay, endTurn, needsPick, playCard, targetsFor } from './rules.js';
import { cloneState, createMatch } from './state.js';

export { createMatch, cloneState, canAttack, canPlay, needsPick, targetsFor, opponentOf };
export { buildRandomDeck } from './deck.js';
export { deriveSeed } from './rng.js';
export { hasEffect, ownerOf, findUnit } from './core.js';
export { buildCardIndex, unprogrammedSlugs } from './mechanics.js';
export { forfeitMatch } from './forfeit.js';
export { mirrorResult, cardDefsFor, eventSlugs, filterEvents, legalActionsFor, viewFor } from './view.js';

const targetId = (t) => (t === 'face' ? 'face' : t.uid);

/** Acciones legales del canal que tiene el turno. Vacío si la partida ha terminado. */
export function legalActions(state) {
    if (state.over) return [];
    const ch = state.channels[state.cur];
    const rival = opponentOf(state, ch);
    const actions = [];

    ch.hand.forEach((card, handIndex) => {
        if (!canPlay(state, ch, handIndex)) return;
        const def = state.cards[card.id];
        if (!needsPick(state, def, ch)) {
            actions.push({ type: 'play', handIndex, targets: [] });

            return;
        }
        const legal = targetsFor(state, def, ch).map(targetId);
        if ((def.picks || 1) === 1) legal.forEach((t) => actions.push({ type: 'play', handIndex, targets: [t] }));
        else legal.forEach((a) => legal.forEach((b) => actions.push({ type: 'play', handIndex, targets: [a, b] })));
    });

    for (const unit of ch.board) {
        if (!canAttack(state, unit)) continue;
        for (const target of [...rival.board.map((u) => u.uid), 'face']) {
            actions.push({ type: 'attack', attacker: unit.uid, target });
        }
    }
    actions.push({ type: 'endTurn' });

    return actions;
}

const illegal = (action) => new Error(`Acción ilegal: ${JSON.stringify(action)}`);

/** Aplica la acción sobre `state` (lo modifica) y devuelve los eventos. Lo usa la simulación por velocidad. */
export function applyActionInPlace(state, action) {
    const c = { s: state, events: [] };
    const ch = state.channels[state.cur];
    if (state.over) throw illegal(action);

    if (action.type === 'endTurn') {
        endTurn(c);
    } else if (action.type === 'play') {
        const picks = (action.targets || []).map((t) => (t === 'face' ? 'face' : findUnit(state, t)));
        if (picks.some((t) => !t)) throw illegal(action);
        if (!playCard(c, ch, action.handIndex, picks)) throw illegal(action);
    } else if (action.type === 'attack') {
        const unit = ch.board.find((u) => u.uid === action.attacker);
        const target = action.target === 'face' ? 'face' : findUnit(state, action.target);
        if (!unit || !target || !attack(c, unit, target)) throw illegal(action);
    } else {
        throw illegal(action);
    }

    return c.events;
}

/** Error de una acción de un canal que no tiene el turno (CAP18-F02-AC03). */
export class NotYourTurn extends Error {
    code = 'not_your_turn';
}

/** Aplica una acción y devuelve el estado nuevo y los eventos. No modifica el estado recibido. */
export function applyAction(state, action) {
    const next = cloneState(state);
    const events = applyActionInPlace(next, action);

    return { state: next, events };
}

/**
 * Aplica la acción en nombre de `channel`: solo si tiene el turno (CAP18-F02-AC03). Si no, lanza NotYourTurn y el estado
 * no cambia (ni siquiera se copia).
 */
export function applyActionAs(state, channel, action) {
    if (state.cur !== channel) throw new NotYourTurn(`El canal ${channel} no tiene el turno.`);

    return applyAction(state, action);
}
