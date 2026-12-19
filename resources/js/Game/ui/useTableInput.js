// Lo que el jugador toca en la mesa: qué cartas y creadores puede usar, a qué objetivos y cómo se convierte en una acción.
// Todo sale de `legalActions` (lo que el servidor dice que es legal), nunca de reglas copiadas en el navegador.
import { findUnit, ownerOf } from '../engine/index.js';
import { lunge } from './effects.js';
import { sound } from './sound.js';
import { useCardDrag } from './useCardDrag.js';

/**
 * @param {{state: {value: object}, legal: {value: Array}, ui: object, compact: {value: boolean}, myTurn: () => boolean,
 *   dispatch: (action: object) => Promise<void>, root: {value: HTMLElement|null}, channel?: number}} options
 *   `channel` es mi canal (0 contra la IA; 0 o 1 entre amigos).
 */
export function useTableInput({ state, legal, ui, compact, myTurn, dispatch, root, channel = 0 }) {
    const s = () => state.value;
    const me = () => s().channels[channel];

    const plays = (idx) => legal.value.filter((a) => a.type === 'play' && a.handIndex === idx);
    const attacksBy = (uid) => legal.value.filter((a) => a.type === 'attack' && a.attacker === uid);
    const canPlayCard = (idx) => myTurn() && plays(idx).length > 0;
    /** Sin ninguna jugada posible (ni jugar ni atacar): solo queda acabar el turno (v0.6/02). */
    const noMoves = () => myTurn() && legal.value.length > 0 && legal.value.every((a) => a.type === 'endTurn');
    const canAttackUnit = (unit) => attacksBy(unit.uid).length > 0;
    const needsPick = (idx) => !plays(idx).some((a) => a.targets.length === 0);
    const picksFor = (idx) => Math.max(...plays(idx).map((a) => a.targets.length));

    /** Objetivos que se pueden elegir ahora: uids de creadores y `'face'`. */
    function validTargets() {
        const out = new Set();
        const sel = ui.sel;
        if (!sel) return out;
        if (sel.type === 'hand') {
            plays(sel.idx)
                .filter((a) => sel.picks.every((pick, i) => a.targets[i] === pick))
                .forEach((a) => a.targets[sel.picks.length] !== undefined && out.add(a.targets[sel.picks.length]));
        } else {
            attacksBy(sel.uid).forEach((a) => out.add(a.target));
        }

        return out;
    }

    /** Hay una carta de la mano elegida que se juega sin objetivo: el hueco de la mesa la recibe (móvil, GAP-090). */
    const canDrop = () => ui.sel?.type === 'hand' && myTurn() && plays(ui.sel.idx).some((a) => a.targets.length === 0);

    function playFromHand(idx) {
        if (!canPlayCard(idx)) return;
        if (needsPick(idx)) ui.sel = { type: 'hand', idx, picks: [] };
        else dispatch({ type: 'play', handIndex: idx, targets: [] });
    }

    const drag = useCardDrag({ ui, cardAt: (idx) => s().cards[me().hand[idx]?.id], canPlayCard, play: playFromHand });

    function pickTarget(target) {
        ui.sel.picks.push(target);
        if (ui.sel.picks.length >= picksFor(ui.sel.idx)) dispatch({ type: 'play', handIndex: ui.sel.idx, targets: ui.sel.picks.slice() });
    }

    async function doAttack(uid, target) {
        if (ui.anim) return;
        ui.anim = true;
        await lunge(root.value, String(uid), target === 'face' ? `face${1 - channel}` : String(target));
        ui.anim = false;
        dispatch({ type: 'attack', attacker: uid, target });
    }

    // ---------- Toques ----------
    const openPeek = (el) => {
        ui.peek = el.dataset.unit !== undefined ? { type: 'unit', uid: +el.dataset.unit } : { type: 'hand', idx: +el.dataset.hand };
    };
    let press = null;
    let pressFired = false;
    let finger = false; // el último gesto fue con dedo o lápiz, no con ratón (v0.6/64)
    let hold = null; // pulsación larga en curso: la carta entera se ve mientras el dedo siga puesto
    const SWIPE_UP = 60; // px hacia arriba con la carta entera para jugarla
    const cancelPress = () => {
        if (press) clearTimeout(press.timer);
        press = null;
    };
    function endHold() {
        if (!hold) return;
        window.removeEventListener('pointermove', onHoldMove);
        window.removeEventListener('pointerup', onHoldEnd);
        window.removeEventListener('pointercancel', onHoldEnd);
        hold = null;
    }
    function onHoldMove(e) {
        if (!hold || hold.idx === undefined || hold.y - e.clientY < SWIPE_UP) return;
        const idx = hold.idx;
        endHold();
        ui.peek = null;
        playFromHand(idx);
    }
    function onHoldEnd() {
        if (hold) ui.peek = null; // soltar cierra sin jugar
        endHold();
    }
    function startHold(el, y) {
        endHold();
        hold = { y, idx: el.dataset.hand !== undefined ? +el.dataset.hand : undefined };
        window.addEventListener('pointermove', onHoldMove);
        window.addEventListener('pointerup', onHoldEnd);
        window.addEventListener('pointercancel', onHoldEnd);
    }

    /** Pulsación larga sobre una carta de la mano o de la mesa: la abre en grande (móvil y tableta). */
    function onPointerDown(e) {
        pressFired = false;
        finger = e.pointerType !== undefined && e.pointerType !== 'mouse';
        drag.onDown(e);
        if (e.pointerType === 'mouse') return;
        const el = e.target.closest?.('[data-unit], [data-hand]');
        if (!el) return;
        press = {
            x: e.clientX,
            y: e.clientY,
            timer: setTimeout(() => {
                press = null;
                pressFired = true;
                if (navigator.vibrate && sound.on) navigator.vibrate(12);
                openPeek(el);
                startHold(el, e.clientY);
            }, 430),
        };
    }
    const onPointerMove = (e) => {
        drag.onMove(e);
        if (ui.drag) cancelPress();
        if (press && Math.hypot(e.clientX - press.x, e.clientY - press.y) > 10) cancelPress();
    };

    function onActivate(el) {
        if (!myTurn()) return;
        const targets = validTargets();
        if (el.dataset.hand !== undefined) {
            const idx = +el.dataset.hand;
            if (ui.sel?.type === 'hand' && ui.sel.idx === idx) ui.sel = null;
            else playFromHand(idx);

            return;
        }
        if (el.dataset.unit !== undefined) {
            const uid = +el.dataset.unit;
            const unit = findUnit(s(), uid);
            if (ui.sel && targets.has(uid)) {
                if (ui.sel.type === 'hand') pickTarget(uid);
                else doAttack(ui.sel.uid, uid);

                return;
            }
            if (unit && ownerOf(s(), unit) === me()) {
                if (ui.sel?.type === 'unit' && ui.sel.uid === uid) ui.sel = null;
                else if (canAttackUnit(unit)) ui.sel = { type: 'unit', uid };
            }

            return;
        }
        if (el.dataset.face && targets.has('face')) {
            if (ui.sel?.type === 'unit') doAttack(ui.sel.uid, 'face');
            else if (ui.sel?.type === 'hand') pickTarget('face');
        }
    }

    const onPointerUp = () => {
        cancelPress();
        drag.onUp();
    };

    const onPointerCancel = () => {
        cancelPress();
        drag.onCancel();
    };

    function onTableClick(e) {
        if (drag.consumeDrop()) return;
        if (pressFired) {
            pressFired = false;

            return;
        }
        // Tocar y tocar: con una carta sin objetivo elegida, el hueco de la mesa la juega.
        if (canDrop() && e.target.closest('[data-drop]')) {
            playFromHand(ui.sel.idx);

            return;
        }
        // Con dedo, un toque corto sobre una carta de la mano la abre entera con JUGAR y CANCELAR (v0.6/64).
        const touched = finger && e.target.closest('[data-hand]');
        if (touched) {
            openPeek(touched);

            return;
        }
        const unitEl = e.target.closest('[data-unit]');
        if (unitEl) ui.inspect = +unitEl.dataset.unit;
        if (compact.value) {
            const handEl = e.target.closest('[data-hand]');
            if (handEl) {
                const idx = +handEl.dataset.hand;
                // Jugable: se sube (o se baja si ya estaba) y se juega tocando el hueco o el objetivo. Si no, se abre entera para ver por qué.
                if (!canPlayCard(idx)) openPeek(handEl);
                else ui.sel = ui.sel?.type === 'hand' && ui.sel.idx === idx ? null : { type: 'hand', idx, picks: [] };

                return;
            }
            if (unitEl) {
                const uid = +unitEl.dataset.unit;
                const unit = findUnit(s(), uid);
                const mineUnit = unit && ownerOf(s(), unit) === me();
                const actionable = myTurn() && (validTargets().has(uid) || (mineUnit && (canAttackUnit(unit) || ui.sel?.uid === uid)));
                if (unit && !actionable) {
                    openPeek(unitEl);

                    return;
                }
            }
        }
        const el = e.target.closest('[data-hand],[data-unit],[data-face]');
        if (el) onActivate(el);
        else if (ui.sel) ui.sel = null;
    }

    const closePeek = () => (ui.peek = null);
    /** Abre la ficha de la carta de la mesa elegida (botón «Ver» de la selección). */
    const peekSelected = () => {
        if (ui.sel?.type === 'unit') ui.peek = { type: 'unit', uid: ui.sel.uid };
    };
    const playPeeked = () => {
        const idx = ui.peek?.idx;
        ui.peek = null;
        if (idx !== undefined) playFromHand(idx);
    };
    const onKey = (e) => {
        if (e.key === 'Escape' && ui.peek) ui.peek = null;
        else if (e.key === 'Escape' && ui.sel) ui.sel = null;
    };

    return {
        canPlayCard, canAttackUnit, canDrop, noMoves, picksFor, validTargets, playPeeked, closePeek, peekSelected, onKey,
        onTableClick, onPointerDown, onPointerMove, onPointerUp, onPointerCancel, cancelPress, endHold,
    };
}
