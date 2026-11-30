// Cliente fino de la partida (ADR-0006): pinta el estado visible que manda el servidor, anima sus eventos
// (efectos, sonido y chat del directo) y solo ofrece las acciones legales que el servidor indica.
// El motor ya no corre en el navegador. Jugar cartas y atacar llegan en v0.2/02: de momento solo se pasa el turno.
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { DONATIONS, reactionsFor } from './chat.js';
import { logLines, makeNameOf } from './describe.js';
import { captureRects, playVisuals } from './effects.js';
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
    const myTurn = () => s().cur === 0 && !ui.busy && !s().over && !ui.anim && legal.value.some((a) => a.type === 'endTurn');
    const viewers = computed(() => s().channels.map((ch) => Math.max(0, ch.viewers)));
    const hint = computed(() => {
        if (s().over) return '';
        if (s().cur !== 0 || ui.busy) return 'La IA está jugando…';

        return 'De momento solo puedes pasar el turno: jugar cartas y atacar llegan pronto.';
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

    async function endTurn() {
        if (!myTurn()) return;
        const oldRects = root.value ? captureRects(root.value) : {};
        ui.busy = true;
        try {
            apply(await send(seq + 1, { type: 'endTurn' }), oldRects);
        } catch (error) {
            // 409: la partida ya iba por otro punto (otra pestaña o un reintento): se retoma desde el estado del servidor.
            if (error?.response?.status === 409) apply({ ...error.response.data, events: [] }, {});
            else pushChat({ sys: true, text: 'No se ha podido conectar con el servidor. Inténtalo de nuevo.' });
        } finally {
            ui.busy = false;
        }
    }

    // ---------- Toques: solo mirar cartas hasta v0.2/02 ----------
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
        const handEl = e.target.closest('[data-hand]');
        if (handEl) openPeek(handEl);
        else if (unitEl && compact.value) openPeek(unitEl);
    }

    const closePeek = () => (ui.peek = null);
    const onKey = (e) => {
        if (e.key === 'Escape' && ui.peek) ui.peek = null;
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
        myTurn, validTargets: () => new Set(), canPlayCard: () => false, canAttackUnit: () => false,
        endTurn, sendChat, toggleSound, closePeek, onTableClick, onPointerDown, onPointerMove, cancelPress,
    };
}
