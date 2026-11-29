// Primitivas de la partida: robar, invocar, dañar, curar y limpiar la mesa.
// Cada una cambia el estado (que es una copia, ver applyAction) y anota en c.events lo que ha pasado.
import { COMEBACK_GAP, LOW_VIEWERS, MAX_BOARD, MAX_HAND, MAX_VIEWERS } from './constants.js';
import { randInt } from './rng.js';

export const emit = (c, type, data = {}) => c.events.push({ type, ...data });

export const opponentOf = (s, ch) => s.channels[1 - ch.index];
export const ownerOf = (s, unit) => s.channels.find((ch) => ch.board.includes(unit));
export const findUnit = (s, uid) => {
    for (const ch of s.channels) {
        const unit = ch.board.find((u) => u.uid === uid);
        if (unit) return unit;
    }

    return null;
};
/** ¿Es esta carta en mesa `id` y sigue con su efecto (no silenciada)? */
export const hasEffect = (unit, id) => !!unit && unit.id === id && !unit.silenced;

export function addToHand(c, ch, id, source = 'deck') {
    if (ch.hand.length >= MAX_HAND) {
        emit(c, 'burn', { channel: ch.index, card: id });

        return;
    }
    ch.hand.push({ cid: ++c.s.nextUid, id });
    emit(c, 'draw', { channel: ch.index, card: id, source });
}

export function draw(c, ch, n = 1) {
    for (let i = 0; i < n; i++) {
        if (!ch.deck.length) {
            ch.fatigue++;
            ch.viewers -= ch.fatigue;
            emit(c, 'fatigue', { channel: ch.index, amount: ch.fatigue });
            continue;
        }
        addToHand(c, ch, ch.deck.pop().id);
    }
}

function makeUnit(c, def) {
    return {
        uid: ++c.s.nextUid,
        id: def.id,
        name: def.name,
        category: def.category,
        rarity: def.rarity,
        token: def.token,
        building: def.building,
        atk: def.atk,
        hp: def.hp,
        maxHp: def.hp,
        baseAtk: def.atk,
        baseHp: def.hp,
        asleep: true,
        attacked: false,
        evade: def.evade || 0,
        immune: def.id === 'auron' ? 2 : 0,
        stun: false,
        stunned: false,
        silenced: false,
        grefg: 0,
    };
}

/** Pone una carta en la mesa de `ch` (sin evento de jugarla). Devuelve la unidad o null si no cabe. */
export function summon(c, ch, id, bonus = 0) {
    if (ch.board.length >= MAX_BOARD) return null;
    const unit = makeUnit(c, c.s.cards[id]);
    unit.atk += bonus;
    unit.hp += bonus;
    unit.maxHp += bonus;
    ch.board.push(unit);
    emit(c, 'enter', { channel: ch.index, uid: unit.uid, card: id });

    return unit;
}

export function buff(c, unit, atk, hp, quiet = false) {
    unit.atk += atk;
    unit.hp += hp;
    unit.maxHp += hp;
    emit(c, 'buff', { uid: unit.uid, atk, hp, quiet });
}

export function silence(c, unit) {
    unit.silenced = true;
    unit.evade = 0;
    unit.immune = 0;
    emit(c, 'silence', { uid: unit.uid });
}

/** Cura los viewers de un canal. Devuelve lo que se ha curado de verdad. */
export function healChannel(c, ch, n) {
    const before = ch.viewers;
    ch.viewers = Math.min(MAX_VIEWERS, ch.viewers + n);
    if (ch.viewers > before) {
        ch.healedTurn = c.s.turn;
        emit(c, 'heal', { channel: ch.index, target: 'face', amount: ch.viewers - before });
    }

    return ch.viewers - before;
}

export function healUnit(c, unit, n) {
    const before = unit.hp;
    unit.hp = Math.min(unit.maxHp, unit.hp + n);
    if (unit.hp > before) emit(c, 'heal', { target: unit.uid, amount: unit.hp - before });
}

/** Daña a un creador o construcción. Devuelve el daño que llega de verdad (0 si es inmune o lo esquiva). */
export function damageUnit(c, unit, n, source = null) {
    if (n <= 0) return 0;
    if (unit.immune > 0) {
        emit(c, 'immune', { uid: unit.uid });

        return 0;
    }
    if (unit.evade && randInt(c.s, 100) < unit.evade) {
        emit(c, 'evade', { uid: unit.uid });

        return 0;
    }
    unit.hp -= n;
    emit(c, 'damage', { target: unit.uid, amount: n, source });

    return n;
}

export function destroy(c, unit) {
    unit.hp = 0;
    emit(c, 'destroy', { uid: unit.uid });
}

/** Daño a un objetivo del rival: un creador o `'face'` (los viewers del rival de `ch`). */
export function hitTarget(c, ch, target, n, source) {
    if (target === 'face') {
        const rival = opponentOf(c.s, ch);
        rival.viewers -= n;
        emit(c, 'damage', { target: 'face', channel: rival.index, amount: n, source });
    } else {
        damageUnit(c, target, n, source);
    }
}

export function checkWin(c) {
    const s = c.s;
    if (s.over) return;
    const [a, b] = s.channels;
    if (a.viewers <= 0 && b.viewers <= 0) s.over = 'draw';
    else if (a.viewers <= 0) s.over = 'lose';
    else if (b.viewers <= 0) s.over = 'win';
    if (s.over) {
        emit(c, 'over', { result: s.over, reason: s.overReason });

        return;
    }
    for (const ch of s.channels) {
        if (ch.viewers <= LOW_VIEWERS && !ch.lowWarned) {
            ch.lowWarned = true;
            emit(c, 'lowViewers', { channel: ch.index });
        }
    }
}

/** Retira de la mesa a quien se ha quedado sin vida y comprueba si la partida ha terminado. */
export function cleanup(c) {
    for (const ch of c.s.channels) {
        for (const unit of ch.board.filter((u) => u.hp <= 0)) {
            emit(c, 'death', { channel: ch.index, uid: unit.uid, card: unit.id, token: unit.token });
            if (!unit.token) ch.fallen.push(unit.id);
        }
        ch.board = ch.board.filter((u) => u.hp > 0);
    }
    checkWin(c);
}

/** Remontada: al empezar tu turno, si vas 5 o más viewers por detrás, tu chat te dona 1 bit. */
export function donate(c, ch) {
    if (opponentOf(c.s, ch).viewers - ch.viewers < COMEBACK_GAP) return;
    ch.bits += 1;
    emit(c, 'comeback', { channel: ch.index });
}
