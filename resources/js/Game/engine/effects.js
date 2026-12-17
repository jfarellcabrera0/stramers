// Efectos de las cartas, identificados por su slug: al entrar (creadores y lugares) y de los memes.
import { MAX_BOARD } from './constants.js';
import {
    addToHand, buff, damageUnit, destroy, draw, emit, hasEffect, healChannel, healUnit, hitTarget,
    opponentOf, silence, summon,
} from './core.js';
import { pickOne, randInt } from './rng.js';

/** Combo de IlloJuan: LMDShow y CameraCafé juntos en la mesa invocan a IlloJuan. */
function comboIllo(c, ch) {
    if (summon(c, ch, 'illojuan')) {
        c.s.combos++;
        emit(c, 'combo', { channel: ch.index });
    }
}

const nonTokenIds = (s) => Object.values(s.cards).filter((d) => !d.token && !d.inert).map((d) => d.id);

/** Gacha de Knekro: al azar, 2 de daño a todos los rivales, 5 de daño a uno o una carta épica. */
export function gacha(c, ch) {
    const rival = opponentOf(c.s, ch);
    const roll = randInt(c.s, 3);
    emit(c, 'gacha', { channel: ch.index, roll });
    if (roll === 0) {
        rival.board.slice().forEach((u) => damageUnit(c, u, 2, 'gacha'));
    } else if (roll === 1) {
        hitTarget(c, ch, rival.board.length ? pickOne(c.s, rival.board) : 'face', 5, 'gacha');
    } else {
        const epics = Object.values(c.s.cards).filter((d) => d.rarity === 'epica' && !d.token && !d.inert);
        if (epics.length) addToHand(c, ch, pickOne(c.s, epics).id, 'effect');
    }
}

/** Efecto al entrar en la mesa. `unit` es la carta recién jugada y `t` su objetivo, si lo pide. */
export function battlecry(c, ch, unit, t) {
    const s = c.s;
    const rival = opponentOf(s, ch);
    const others = ch.board.filter((x) => x !== unit);
    const note = (data = {}) => emit(c, 'effect', { channel: ch.index, card: unit.id, uid: unit.uid, ...data });

    switch (unit.id) {
        case 'jagger':
            s.channels.forEach((q) => q.board.forEach((x) => { if (x !== unit && !x.building) destroy(c, x); }));
            note();
            break;
        case 'ibai':
            hitTarget(c, ch, pickOne(s, [...rival.board, 'face']), 4, 'ibai');
            break;
        case 'dross': {
            const pool = ch.fallen.slice();
            let n = 0;
            while (ch.board.length < MAX_BOARD && pool.length) {
                summon(c, ch, pool.splice(randInt(s, pool.length), 1)[0]);
                n++;
            }
            note({ count: n });
            break;
        }
        case 'xokas':
            if (t) { silence(c, t); note({ target: t.uid }); }
            break;
        case 'willy':
            if (summon(c, ch, 'golem')) note();
            break;
        case 'lmd':
            if (others.some((x) => hasEffect(x, 'camera'))) comboIllo(c, ch);
            break;
        case 'camera':
            if (others.some((x) => hasEffect(x, 'lmd'))) comboIllo(c, ch);
            break;
        case 'jordi':
            if (t) buff(c, t, 4, 4);
            break;
        case 'barbeq':
            if (t) buff(c, t, 2, 2);
            break;
        case 'dalas':
            if (t) { destroy(c, t); note({ target: t.uid }); }
            break;
        case 'millor': {
            const card = pickOne(s, nonTokenIds(s));
            addToHand(c, ch, card, 'effect');
            note({ gained: card });
            break;
        }
        case 'horcus':
            if (t) hitTarget(c, ch, t, 2, 'horcus');
            break;
        case 'mixwell':
            if (others.length) buff(c, unit, others.length, others.length);
            break;
        case 'paracetamor':
            healChannel(c, ch, 4);
            break;
        case 'shylily':
            if (ch.healedTurn === s.turn && summon(c, ch, 'shylily')) note();
            break;
        case 'esport': {
            const weakest = others.filter((x) => !x.building).sort((a, b) => a.hp - b.hp)[0];
            if (weakest) buff(c, weakest, 1, 1);
            break;
        }
    }
}

/** Efecto de un meme. `picks` son los objetivos elegidos (creadores o 'face'). */
export function spell(c, ch, def, picks) {
    const s = c.s;
    const rival = opponentOf(s, ch);
    const t = picks[0];

    switch (def.id) {
        case 'politica':
            draw(c, ch, 2);
            break;
        case 'suckway':
            destroy(c, t);
            healChannel(c, ch, 3);
            break;
        case 'asmr':
            ch.board.forEach((u) => healUnit(c, u, 4));
            break;
        case 'patentado':
            t.immune = Math.max(t.immune, 1);
            emit(c, 'effect', { channel: ch.index, card: def.id, target: t.uid });
            break;
        case 'impuestos':
            rival.maxBits = Math.max(0, rival.maxBits - 1);
            emit(c, 'effect', { channel: ch.index, card: def.id });
            break;
        case 'lag':
            t.stun = true;
            emit(c, 'effect', { channel: ch.index, card: def.id, target: t.uid });
            break;
        case 'raid': {
            let n = 0;
            while (n < 3 && summon(c, ch, 'espectador', 1)) n++;
            emit(c, 'effect', { channel: ch.index, card: def.id, count: n });
            break;
        }
        case 'facturas':
            rival.board.slice().forEach((u) => damageUnit(c, u, 3, def.id));
            break;
        case 'twitch':
            ch.bits += 3;
            emit(c, 'bits', { channel: ch.index, amount: 3 });
            break;
        case 'podcast':
            ch.board.forEach((u) => { if (!u.building) buff(c, u, 2, 2, true); });
            break;
        case 'polimorf': {
            const i = rival.board.indexOf(t);
            if (i >= 0) {
                const rodent = summonInPlace(c, rival, i, 'roedor');
                emit(c, 'effect', { channel: ch.index, card: def.id, target: t.uid, into: rodent.uid });
            }
            break;
        }
        case 'callate':
            silence(c, t);
            break;
        case 'piromancia':
            picks.forEach((x) => { if (x === 'face' || x.hp > 0) hitTarget(c, ch, x, 1, def.id); });
            break;
    }
}

/** Sustituye al creador de la posición `i` por otra carta, conservando el orden de la mesa (Polimoooorf). */
function summonInPlace(c, ch, i, id) {
    ch.board.splice(i, 1); // el creador transformado desaparece sin contar como caído
    const unit = summon(c, ch, id); // al quitarlo hay sitio; `summon` lo añade al final
    ch.board.pop();
    ch.board.splice(i, 0, unit);

    return unit;
}
