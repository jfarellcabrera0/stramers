// Cliente fino de la partida (ADR-0006): pinta el estado visible que manda el servidor, anima sus eventos
// (efectos, sonido y chat del directo) y solo ofrece las acciones legales que el servidor indica.
// El motor ya no corre en el navegador: jugar cartas, atacar y pasar el turno son acciones que el servidor aplica.
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { DONATIONS, reactionsFor } from './chat.js';
import { logLines, makeNameOf } from './describe.js';
import { findUnit, ownerOf } from '../engine/index.js';
import { captureRects, lunge, playVisuals } from './effects.js';
import { sound } from './sound.js';
import { useStreamChat } from './useStreamChat.js';
import { visualsFor } from './visuals.js';

const MAX_VIEWERS = 20;

/**
 * @param {{initial: {seq: number, view: object, legalActions: Array, events: Array}, send: (seq: number, action: object) => Promise<object>,
 *   root: {value: HTMLElement|null}, layer: {value: HTMLElement|null}}} options
 *   `send` devuelve la respuesta del servidor `{seq, events, view, legalActions, over}`; en un 409 lanza el error con `response.data`.
 */
export function useMatch({ initial, send, root, layer }) {
    const mq = window.matchMedia('(max-width: 600px)');
    const compact = ref(mq.matches);
    const onMq = () => (compact.value = mq.matches);

    const { chat, later, pushChat, fake, react, sendChat, pick } = useStreamChat();
    const cards = {};
    const withCards = (view) => Object.assign(cards, view.cards) && { ...view, cards: { ...cards } };

    const state = shallowRef(withCards(initial.view));
    const legal = shallowRef(initial.legalActions);
    const ui = reactive({ sel: null, peek: null, inspect: null, busy: false, anim: false, entered: new Set(), hit: new Set(), prevViewers: [MAX_VIEWERS, MAX_VIEWERS] });
    const sfxOn = ref(sound.on);
    let seq = initial.seq;

    const s = () => state.value;
    const me = () => s().channels[0];
    const myTurn = () => s().cur === 0 && !ui.busy && !s().over && !ui.anim && legal.value.some((a) => a.type === 'endTurn');

    // Todo lo que se puede hacer sale de `legalActions` (lo que el servidor dice que es legal), nunca de reglas copiadas aquí.
    const plays = (idx) => legal.value.filter((a) => a.type === 'play' && a.handIndex === idx);
    const attacksBy = (uid) => legal.value.filter((a) => a.type === 'attack' && a.attacker === uid);
    const canPlayCard = (idx) => myTurn() && plays(idx).length > 0;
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
    const viewers = computed(() => s().channels.map((ch) => Math.max(0, ch.viewers)));
    const hint = computed(() => {
        const st = s();
        if (st.over) return '';
        if (st.cur !== 0 || ui.busy) return 'La IA está jugando…';
        const cancel = compact.value ? 'Toca la carta otra vez para cancelar.' : 'Esc para cancelar.';
        if (ui.sel?.type === 'hand') {
            const n = picksFor(ui.sel.idx);

            return n > 1 ? `Elige objetivo ${ui.sel.picks.length + 1} de ${n}, marcado en rojo. ${cancel}` : `Elige un objetivo marcado en rojo. ${cancel}`;
        }
        if (ui.sel?.type === 'unit') return `Elige a quién atacar. ${compact.value ? 'Toca otra vez a tu creador para cancelar.' : 'Esc para cancelar.'}`;
        if (legal.value.some((a) => a.type !== 'endTurn')) {
            return compact.value ? 'Toca una carta verde para jugarla o un creador listo para atacar.' : 'Juega cartas con borde verde o ataca con tus creadores listos.';
        }

        return 'No te quedan acciones. Pasa el turno.';
    });

    const flash = (set, uids) => {
        set.clear();
        uids.forEach((u) => set.add(u));
        later(() => set.clear(), 600);
    };

    function present(before, after, events, oldRects) {
        const nameOf = makeNameOf(before, after, events, after.cards);
        logLines(events, nameOf, after.cards).forEach((text) => pushChat({ sys: true, text }));
        reactionsFor(events, nameOf, after.cards).forEach(react);
        if (events.some((e) => e.type === 'comeback' && e.channel === 0)) later(() => fake(pick(DONATIONS), { don: true }), 300);

        const visuals = visualsFor(events, after.cards);
        flash(ui.entered, visuals.entered);
        flash(ui.hit, visuals.hit);
        ui.prevViewers = before.channels.map((ch) => Math.max(0, ch.viewers));
        later(() => (ui.prevViewers = viewers.value.slice()), 1000);

        nextTick().then(() => {
            if (!root.value || !layer.value) return;
            playVisuals(root.value, layer.value, visuals, oldRects);
            visuals.sounds.slice(0, 3).forEach((name, i) => later(() => sound.play(name), i * 70));
            if (sound.on && navigator.vibrate && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                if (visuals.sounds.includes('win')) navigator.vibrate([40, 60, 40, 60, 120]);
                else if (visuals.sounds.includes('lose')) navigator.vibrate(250);
                else if (events.some((e) => e.type === 'damage' && e.target === 'face' && e.channel === 0)) navigator.vibrate(visuals.shake ? 90 : 40);
            }
        });
    }

    /** Aplica una respuesta del servidor: nuevo estado visible y animación de sus eventos. */
    function apply(response, oldRects) {
        const before = s();
        state.value = withCards(response.view);
        legal.value = response.legalActions;
        seq = response.seq;
        ui.sel = null;
        if (response.view.over) ui.peek = null;
        present(before, s(), response.events, oldRects);
    }

    /** Envía con seq+1. Si no llega respuesta, reintenta una vez con el mismo seq: el servidor no aplica dos veces (CAP11-F01-AC11). */
    async function sendOnce(action) {
        try {
            return await send(seq + 1, action);
        } catch (error) {
            if (error?.response) throw error;

            return send(seq + 1, action);
        }
    }

    /** Envía una acción al servidor y pinta su respuesta. Con la acción en vuelo los botones quedan desactivados (`ui.busy`). */
    async function dispatch(action) {
        if (ui.busy) return;
        const oldRects = root.value ? captureRects(root.value) : {};
        ui.busy = true;
        try {
            apply(await sendOnce(action), oldRects);
        } catch (error) {
            const data = error?.response?.data;
            // 409: la partida ya iba por otro punto (otra pestaña o un reintento): se retoma desde el estado del servidor.
            if (error?.response?.status === 409 && data?.view) apply({ ...data, events: [] }, {});
            else {
                ui.sel = null;
                pushChat({ sys: true, text: 'No se ha podido aplicar, inténtalo de nuevo.' });
            }
        } finally {
            ui.busy = false;
        }
    }

    function playFromHand(idx) {
        if (!canPlayCard(idx)) return;
        if (needsPick(idx)) ui.sel = { type: 'hand', idx, picks: [] };
        else dispatch({ type: 'play', handIndex: idx, targets: [] });
    }

    function pickTarget(target) {
        ui.sel.picks.push(target);
        if (ui.sel.picks.length >= picksFor(ui.sel.idx)) dispatch({ type: 'play', handIndex: ui.sel.idx, targets: ui.sel.picks.slice() });
    }

    async function doAttack(uid, target) {
        if (ui.anim) return;
        ui.anim = true;
        await lunge(root.value, String(uid), target === 'face' ? 'face1' : String(target));
        ui.anim = false;
        dispatch({ type: 'attack', attacker: uid, target });
    }

    const endTurn = () => myTurn() && dispatch({ type: 'endTurn' });

    // ---------- Toques ----------
    const openPeek = (el) => {
        ui.peek = el.dataset.unit !== undefined ? { type: 'unit', uid: +el.dataset.unit } : { type: 'hand', idx: +el.dataset.hand };
    };
    let press = null;
    let pressFired = false;
    const cancelPress = () => {
        if (press) clearTimeout(press.timer);
        press = null;
    };

    /** Pulsación larga sobre una carta de la mano o de la mesa: la abre en grande (móvil y tableta). */
    function onPointerDown(e) {
        pressFired = false;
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
            }, 430),
        };
    }
    const onPointerMove = (e) => {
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

    function onTableClick(e) {
        if (pressFired) {
            pressFired = false;

            return;
        }
        const unitEl = e.target.closest('[data-unit]');
        if (unitEl) ui.inspect = +unitEl.dataset.unit;
        if (compact.value) {
            const handEl = e.target.closest('[data-hand]');
            if (handEl && !(ui.sel?.type === 'hand' && ui.sel.idx === +handEl.dataset.hand)) {
                openPeek(handEl);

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
    const playPeeked = () => {
        const idx = ui.peek?.idx;
        ui.peek = null;
        if (idx !== undefined) playFromHand(idx);
    };
    const onKey = (e) => {
        if (e.key === 'Escape' && ui.peek) ui.peek = null;
        else if (e.key === 'Escape' && ui.sel) ui.sel = null;
    };
    const toggleSound = () => (sfxOn.value = sound.toggle());

    onMounted(() => {
        mq.addEventListener?.('change', onMq);
        document.addEventListener('keydown', onKey);
        const first = s().firstChannel;
        pushChat({ sys: true, text: first === 0 ? 'Nueva partida. Empiezas tú.' : 'Nueva partida. Empieza el rival: tú robas una carta extra y recibes un Twitch.' });
        fake(pick(['empieza el directo POG', 'VAMOOOS', 'llego justo', 'a por la W']));
        present(s(), s(), initial.events, {});
    });
    onBeforeUnmount(() => {
        mq.removeEventListener?.('change', onMq);
        document.removeEventListener('keydown', onKey);
        cancelPress();
    });

    return {
        state, ui, chat, sfxOn, compact, hint, viewers,
        myTurn, validTargets, canPlayCard, canAttackUnit,
        endTurn, sendChat, toggleSound, closePeek, playPeeked, onTableClick, onPointerDown, onPointerMove, cancelPress,
    };
}
