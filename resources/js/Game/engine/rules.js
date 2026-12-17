// Reglas de la partida: objetivos, jugar cartas, atacar y turnos.
import { GREFG_TURNS, MAX_BITS, MAX_BOARD } from './constants.js';
import {
    buff, checkWin, cleanup, damageUnit, destroy, donate, draw, emit, hasEffect, healChannel, healUnit,
    opponentOf, ownerOf, summon,
} from './core.js';
import { battlecry, gacha, spell } from './effects.js';
import { pickOne } from './rng.js';

/** Objetivos legales de una carta con objetivo: creadores o 'face' (los viewers del rival). */
export function targetsFor(s, def, ch) {
    const rival = opponentOf(s, ch);
    switch (def.target) {
        case 'enemy': return rival.board.slice();
        case 'ally': return ch.board.slice();
        case 'enemyWeak': return rival.board.filter((u) => u.atk <= 3);
        case 'enemyAny': return [...rival.board, 'face'];
        default: return [];
    }
}

export const needsPick = (s, def, ch) => !!def.target && targetsFor(s, def, ch).length > 0;

export function canPlay(s, ch, idx) {
    const def = s.cards[ch.hand[idx]?.id];
    if (!def || def.cost > ch.bits) return false;
    if (def.isUnit && ch.board.length >= MAX_BOARD) return false;
    if (def.target && !def.optional && !targetsFor(s, def, ch).length) return false;

    return true;
}

export const canAttack = (s, unit) =>
    !!ownerOf(s, unit) && !unit.building && !unit.asleep && !unit.attacked && !unit.stunned && unit.atk > 0;

/** Juega la carta `idx` de la mano de `ch`. `picks` son los objetivos ya resueltos. Devuelve false si es ilegal. */
export function playCard(c, ch, idx, picks = []) {
    const s = c.s;
    if (s.over || !canPlay(s, ch, idx)) return false;
    const def = s.cards[ch.hand[idx].id];
    const legal = targetsFor(s, def, ch);
    const need = needsPick(s, def, ch) ? def.picks || 1 : 0;
    if (picks.length < need || picks.some((t) => !legal.includes(t))) return false;

    ch.bits -= def.cost;
    ch.hand.splice(idx, 1);
    if (!ch.played.includes(def.id)) ch.played.push(def.id);
    emit(c, 'play', { channel: ch.index, card: def.id, category: def.category });

    if (def.stage && s.experiments?.stage) {
        // Escenario (CAP19-F01-AC02): ocupa la zona compartida y echa al anterior, sea de quien sea.
        const replaced = s.stage?.slug ?? null;
        s.stage = { slug: def.id, owner: ch.index };
        emit(c, 'stageSet', { channel: ch.index, card: def.id, replaced });
    } else if (def.isUnit) {
        const unit = summon(c, ch, def.id);
        battlecry(c, ch, unit, picks[0]);
    } else {
        emit(c, 'cast', { channel: ch.index, card: def.id });
        spell(c, ch, def, picks);
        ch.board.forEach((u) => { if (hasEffect(u, 'pionera')) buff(c, u, 1, 1); });
        // Reddit (CAP19, OQ-022): la primera vez en cada turno que su dueño juega un meme, roba.
        const staged = s.stage ? s.cards[s.stage.slug]?.stage : null;
        if (staged?.memeDraw && s.stage.owner === ch.index && def.category === 'meme' && s.stage.drawnTurn !== s.turn) {
            s.stage.drawnTurn = s.turn;
            emit(c, 'effect', { channel: ch.index, card: s.stage.slug });
            draw(c, ch, staged.memeDraw);
        }
    }
    cleanup(c);

    return true;
}

/** Ataca con `unit` a un creador del rival o a sus viewers (`'face'`). Devuelve false si es ilegal. */
export function attack(c, unit, target) {
    const s = c.s;
    if (s.over || !unit || !canAttack(s, unit)) return false;
    const ch = ownerOf(s, unit);
    const rival = opponentOf(s, ch);
    if (target !== 'face' && !rival.board.includes(target)) return false;

    if (hasEffect(unit, 'momo')) buff(c, unit, 1, 1);
    let dealt = 0;
    if (target === 'face') {
        dealt = unit.atk;
        rival.viewers -= dealt;
        emit(c, 'damage', { target: 'face', channel: rival.index, amount: dealt, source: unit.id, attacker: unit.uid });
    } else {
        // La Velada del Año (CAP19, OQ-022): regla para los dos, +1 de daño a los dos creadores que se pegan.
        const bonus = (s.stage ? s.cards[s.stage.slug]?.stage?.duelBonus : 0) || 0;
        dealt = damageUnit(c, target, unit.atk + bonus, unit.id);
        damageUnit(c, unit, target.atk > 0 ? target.atk + bonus : 0, target.id);
        if (hasEffect(target, 'tonachot')) {
            destroy(c, unit);
            emit(c, 'effect', { channel: rival.index, card: 'tonachot', uid: target.uid });
        }
    }
    unit.attacked = true;
    ch.attacks++;
    emit(c, 'attack', { channel: ch.index, attacker: unit.uid, target: target === 'face' ? 'face' : target.uid, damage: dealt });
    if (dealt > 0) {
        if (hasEffect(unit, 'lucille')) healChannel(c, ch, dealt);
        if (hasEffect(unit, 'knekro')) gacha(c, ch);
    }
    cleanup(c);

    return true;
}

export function startTurn(c) {
    const s = c.s;
    const ch = s.channels[s.cur];
    s.turn++;
    ch.maxBits = Math.min(MAX_BITS, ch.maxBits + 1);
    ch.bits = ch.maxBits;
    ch.attacks = 0;
    emit(c, 'turnStart', { channel: ch.index, turn: s.turn });
    donate(c, ch);

    for (const unit of ch.board) {
        unit.asleep = false;
        unit.attacked = false;
        unit.stunned = unit.stun;
        unit.stun = false;
        if (unit.immune > 0) unit.immune--;
    }

    // Escenario de Andorra (CAP19, OQ-022): cura al empezar el turno de su dueño.
    const staged = s.stage ? s.cards[s.stage.slug]?.stage : null;
    if (staged?.heal && s.stage.owner === ch.index) {
        const hurt = ch.board.filter((x) => !x.building && x.hp < x.maxHp);
        if (hurt.length) healUnit(c, pickOne(s, hurt), staged.heal);
    }

    // Escenarios de Colaboración con gran marca y La caída de los influencers (CAP19, OQ-022).
    if (staged?.bonusBits && s.stage.owner === ch.index) {
        ch.bits += staged.bonusBits;
        emit(c, 'effect', { channel: ch.index, card: s.stage.slug });
    }
    if (staged?.topAtkDamage) {
        const creators = ch.board.filter((x) => !x.building);
        const top = Math.max(0, ...creators.map((x) => x.atk));
        const biggest = creators.filter((x) => x.atk === top);
        if (biggest.length) {
            emit(c, 'effect', { channel: ch.index, card: s.stage.slug });
            damageUnit(c, pickOne(s, biggest), staged.topAtkDamage, s.stage.slug);
            cleanup(c);
        }
    }

    // Andorra cura 4 a un aliado herido al azar al empezar tu turno.
    ch.board.filter((u) => hasEffect(u, 'andorra')).forEach(() => {
        const hurt = ch.board.filter((x) => !x.building && x.hp < x.maxHp);
        if (hurt.length) healUnit(c, pickOne(s, hurt), 4);
    });

    // Récord de TheGrefg: si sobrevive 3 de tus turnos, ganas la partida.
    for (const unit of ch.board) {
        if (!hasEffect(unit, 'grefg') || s.over) continue;
        unit.grefg++;
        emit(c, 'record', { channel: ch.index, uid: unit.uid, turns: unit.grefg });
        if (unit.grefg >= GREFG_TURNS) {
            s.over = ch.index === 0 ? 'win' : 'lose'; // el resultado es el del canal 0
            s.overReason = 'grefg';
            emit(c, 'over', { result: s.over, reason: s.overReason });
        }
    }

    draw(c, ch);
    checkWin(c);
}

export function endTurn(c) {
    if (c.s.over) return;
    c.s.cur = 1 - c.s.cur;
    startTurn(c);
}
