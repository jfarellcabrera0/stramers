// Orquesta una partida en la pantalla: guarda el estado del motor, traduce los toques del jugador en acciones,
// hace jugar a la IA con sus pausas y reparte los eventos entre los efectos, el sonido y el chat del directo.
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { chooseAction } from '../ai/index.js';
import { applyAction, buildRandomDeck, canAttack, canPlay, createMatch, findUnit, needsPick, ownerOf, targetsFor } from '../engine/index.js';
import { colorOf, DONATIONS, LINES, messagesFor, reactionsFor, replyPool, VIEWERS } from './chat.js';
import { logLines, makeNameOf } from './describe.js';
import { captureRects, lunge, playVisuals } from './effects.js';
import { sound } from './sound.js';
import { visualsFor } from './visuals.js';

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const pick = (list) => list[Math.floor(Math.random() * list.length)];
const MAX_CHAT = 120;
const MAX_VIEWERS = 20;

/**
 * @param {{cards: Array, deck: string[]|null, seed: number, root: {value: HTMLElement|null}, layer: {value: HTMLElement|null}}} options
 */
export function useMatch({ cards, deck, seed, root, layer }) {
    const mq = window.matchMedia('(max-width: 600px)');
    const compact = ref(mq.matches);
    const onMq = () => (compact.value = mq.matches);

    const state = shallowRef(null);
    const ui = reactive({ sel: null, peek: null, inspect: null, busy: false, anim: false, entered: new Set(), hit: new Set(), prevViewers: [MAX_VIEWERS, MAX_VIEWERS] });
    const chat = ref([]);
    const sfxOn = ref(sound.on);
    const timers = new Set();
    let generation = 0;

    const later = (fn, ms) => {
        const id = setTimeout(() => { timers.delete(id); fn(); }, ms);
        timers.add(id);
    };

    // ---------- Chat ----------
    const pushChat = (message) => {
        chat.value = [...chat.value, message].slice(-MAX_CHAT);
    };
    const fake = (text, extra = {}) => {
        const user = extra.user ?? pick(VIEWERS);
        pushChat({ user, color: colorOf(user), text, ...extra });
    };
    const react = (reaction) => messagesFor(reaction).forEach((text, i) => later(() => fake(text), 250 + i * (350 + Math.random() * 500)));
    const sendChat = (text) => {
        const clean = text.trim();
        if (!clean) return;
        pushChat({ user: 'Tú', color: 'var(--live)', text: clean, streamer: true });
        const replies = replyPool(clean);
        later(() => fake(pick(replies)), 700 + Math.random() * 800);
        if (Math.random() < 0.5) later(() => fake(pick(replies)), 1500 + Math.random() * 900);
    };

    // ---------- Consultas ----------
    const s = () => state.value;
    const me = () => s().channels[0];
    const myTurn = () => s().cur === 0 && !ui.busy && !s().over && !ui.anim;
    const viewers = computed(() => s().channels.map((ch) => Math.max(0, ch.viewers)));

    function validTargets() {
        const out = new Set();
        if (!ui.sel) return out;
        if (ui.sel.type === 'hand') {
            targetsFor(s(), s().cards[me().hand[ui.sel.idx].id], me()).forEach((t) => out.add(t === 'face' ? 'face' : t.uid));
        } else if (findUnit(s(), ui.sel.uid)) {
            s().channels[1].board.forEach((u) => out.add(u.uid));
            out.add('face');
        }

        return out;
    }

    const hint = computed(() => {
        const st = s();
        if (st.over) return '';
        if (st.cur !== 0) return 'La IA está jugando…';
        const cancel = compact.value ? 'Toca la carta otra vez para cancelar.' : 'Esc para cancelar.';
        if (ui.sel?.type === 'hand') {
            const n = st.cards[me().hand[ui.sel.idx].id].picks || 1;

            return n > 1 ? `Elige objetivo ${ui.sel.picks.length + 1} de ${n}, marcado en rojo. ${cancel}` : `Elige un objetivo marcado en rojo. ${cancel}`;
        }
        if (ui.sel?.type === 'unit') return `Elige a quién atacar. ${compact.value ? 'Toca otra vez a tu creador para cancelar.' : 'Esc para cancelar.'}`;
        const p = me();
        if (p.hand.some((_, i) => canPlay(st, p, i)) || p.board.some((u) => canAttack(st, u))) {
            return compact.value ? 'Toca una carta verde para jugarla o un creador listo para atacar.' : 'Juega cartas con borde verde o ataca con tus creadores listos.';
        }

        return 'No te quedan acciones. Pasa el turno.';
    });

    // ---------- Acciones ----------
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

    function dispatch(action) {
        const before = s();
        const oldRects = root.value ? captureRects(root.value) : {};
        const { state: after, events } = applyAction(before, action);
        state.value = after;
        ui.sel = null;
        if (after.over) ui.peek = null;
        present(before, after, events, oldRects);
        if (action.type === 'endTurn' && !after.over && after.cur === 1) runAi();
    }

    async function runAi() {
        const mine = generation;
        ui.busy = true;
        await wait(700);
        for (let guard = 0; guard < 200; guard++) {
            if (mine !== generation || s().over) break;
            const action = chooseAction(s());
            if (action.type === 'attack') {
                const target = action.target === 'face' ? 'face0' : String(action.target);
                ui.anim = true;
                await lunge(root.value, String(action.attacker), target);
                ui.anim = false;
                if (mine !== generation) return;
            }
            dispatch(action);
            if (action.type === 'endTurn') break;
            await wait(action.type === 'attack' ? 650 : 800);
        }
        if (mine === generation) ui.busy = false;
    }

    function playFromHand(idx) {
        const p = me();
        if (!myTurn() || !p.hand[idx] || !canPlay(s(), p, idx)) return;
        if (needsPick(s(), s().cards[p.hand[idx].id], p)) ui.sel = { type: 'hand', idx, picks: [] };
        else dispatch({ type: 'play', handIndex: idx, targets: [] });
    }

    function pickTarget(target) {
        const need = s().cards[me().hand[ui.sel.idx].id].picks || 1;
        ui.sel.picks.push(target);
        if (ui.sel.picks.length >= need) dispatch({ type: 'play', handIndex: ui.sel.idx, targets: ui.sel.picks.slice() });
    }

    async function doAttack(uid, target) {
        if (ui.anim) return;
        ui.anim = true;
        await lunge(root.value, String(uid), target === 'face' ? 'face1' : String(target));
        ui.anim = false;
        dispatch({ type: 'attack', attacker: uid, target });
    }

    function endTurn() {
        if (myTurn()) dispatch({ type: 'endTurn' });
    }

    // ---------- Toques ----------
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
                else if (canAttack(s(), unit)) ui.sel = { type: 'unit', uid };
            }

            return;
        }
        if (el.dataset.face && targets.has('face')) {
            if (ui.sel?.type === 'unit') doAttack(ui.sel.uid, 'face');
            else if (ui.sel?.type === 'hand') pickTarget('face');
        }
    }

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
                const actionable = myTurn() && (validTargets().has(uid) || (mineUnit && (canAttack(s(), unit) || ui.sel?.uid === uid)));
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

    // ---------- Partida ----------
    function start(newSeed) {
        generation++;
        const rng = newSeed >>> 0;
        state.value = createMatch({
            cards,
            playerDeck: deck ?? buildRandomDeck(cards, rng + 1),
            aiDeck: buildRandomDeck(cards, rng + 2),
            seed: rng,
        });
        Object.assign(ui, { sel: null, peek: null, inspect: null, busy: false, anim: false });
        ui.prevViewers = [MAX_VIEWERS, MAX_VIEWERS];
        chat.value = [];
        if (s().unprogrammed.length) console.warn('Cartas del catálogo sin efecto programado en el motor (se juegan sin efecto):', s().unprogrammed.join(', '));
        const first = s().firstChannel;
        pushChat({ sys: true, text: first === 0 ? 'Nueva partida. Empiezas tú.' : 'Nueva partida. Empieza el rival: tú robas una carta extra y recibes un Twitch.' });
        fake(pick(['empieza el directo POG', 'VAMOOOS', 'llego justo', 'a por la W']));
        present(s(), s(), s().initialEvents, {});
        if (s().cur === 1) runAi();
    }

    let ambient = null;
    onMounted(() => {
        mq.addEventListener?.('change', onMq);
        document.addEventListener('keydown', onKey);
        ambient = setInterval(() => {
            if (Math.random() < 0.45) fake(pick(LINES.ambient));
        }, 3500);
        start(seed);
    });
    onBeforeUnmount(() => {
        generation++;
        mq.removeEventListener?.('change', onMq);
        document.removeEventListener('keydown', onKey);
        clearInterval(ambient);
        timers.forEach(clearTimeout);
        cancelPress();
    });

    return {
        state, ui, chat, sfxOn, compact, hint, viewers,
        myTurn, validTargets, canPlayCard: (idx) => myTurn() && canPlay(s(), me(), idx), canAttackUnit: (u) => canAttack(s(), u),
        endTurn, sendChat, toggleSound, closePeek, playPeeked, onTableClick, onPointerDown, onPointerMove, cancelPress, start,
    };
}
