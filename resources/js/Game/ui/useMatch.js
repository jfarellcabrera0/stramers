// Cliente fino de la partida (ADR-0006): pinta el estado visible que manda el servidor, anima sus eventos
// (efectos, sonido y chat del directo) y solo ofrece las acciones legales que el servidor indica.
// El motor ya no corre en el navegador: jugar cartas, atacar y pasar el turno son acciones que el servidor aplica.
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { DONATIONS, reactionsFor } from './chat.js';
import { logLines, makeNameOf, turnHint } from './describe.js';
import { allEvents, hasSteps, playSteps } from './aiSteps.js';
import { hasOpening, markOpeningPlayed } from './firstAiTurn.js';
import { createRivalFeed, createSeqPoll, listenRival } from './rivalFeed.js';
import { captureRects, flipCards, flyToBoard, lunge, markAttack, playEventsInOrder } from './effects.js';
import { sound } from './sound.js';
import { music } from '@/audio';
import { vibrate } from '@/composables/useComfort.js';
import { useAnimations } from './useAnimations.js';
import { useStreamChat } from './useStreamChat.js';
import { useTableInput } from './useTableInput.js';
import { useTurnTime } from './useTurnTime.js';
import { playsOf, pushHistory, sceneMs, sceneOf } from './rivalPlay.js';
import { visualsFor } from './visuals.js';

const MAX_VIEWERS = 20;

/**
 * @param {{initial: {seq: number, view: object, legalActions: Array, events: Array}, send: (seq: number, action: object) => Promise<object>,
 *   root: {value: HTMLElement|null}, layer: {value: HTMLElement|null}, channel?: number, friend?: boolean, matchId?: number,
 *   userId?: number, echo?: object|null, fetchView?: () => Promise<object|null>}} options
 *   `send` devuelve la respuesta del servidor `{seq, events, view, legalActions, over}`; en un 409 lanza el error con `response.data`.
 *   `channel` es mi canal (0 contra la IA; 0 o 1 entre amigos). En una partida entre amigos (`friend`), `echo` escucha la acción
 *   del rival en `private-player.{userId}` y `fetchView` pide el estado visible (`GET /partidas/{match}`) para resincronizar y `fetchSeq` solo el `seq` actual del
 *   servidor (`GET /partidas/{match}?seq=1`) para la consulta de respaldo cada 10 s (CAP18-F02-AC08).
 */
export function useMatch({ initial, send, root, layer, channel = 0, friend = false, matchId = null, userId = null, echo = null, fetchView = null, fetchSeq = null }) {
    const mq = window.matchMedia('(max-width: 600px)');
    const compact = ref(mq.matches);
    const onMq = () => (compact.value = mq.matches);

    const { chat, later, pushChat, fake, react, sendChat, pick } = useStreamChat();
    const cards = {};
    const withCards = (view) => Object.assign(cards, view.cards) && { ...view, cards: { ...cards } };

    // Si empieza la IA (CAP11-F01-AC16) se abre en lo que el jugador veía antes de su turno y sin acciones hasta acabar de reproducirlo.
    const opening = hasOpening(initial, matchId);
    const state = shallowRef(withCards(opening ? initial.initialView : initial.view));
    const legal = shallowRef(opening ? [] : initial.legalActions);
    const me = channel;
    const ui = reactive({ sel: null, peek: null, inspect: null, busy: false, thinking: false, anim: false, entered: new Set(), hit: new Set(), prevViewers: [MAX_VIEWERS, MAX_VIEWERS], drag: null, scene: null, sceneTargets: new Set(), history: [], historyPeek: null });
    const sfxOn = ref(sound.on);
    let seq = initial.seq;
    let unmounted = false;
    const reward = ref(initial.reward ?? null); // monedas del fin de partida (CAP11-F02): llegan con la respuesta del fin

    const tutorial = ref(initial.tutorial ?? null); // solo en el tutorial: { step, total, done } (CAP22-F01-AC02)
    const tutorialPack = ref(initial.tutorialPack ?? null); // sobre Normal gratis, solo en la respuesta que cierra el tutorial la primera vez (CAP22-F01-AC04)
    const xp = ref(initial.xp ?? null); // XP del fin de partida (CAP13-F01), también de la respuesta del fin
    const levelUp = ref(initial.levelUp ?? null); // niveles cruzados con la partida (CAP13-F01-AC03)
    const summary = ref(initial.summary ?? null); // cifras de la partida (CAP23, v0.6/32)
    const progress = ref(initial.progress ?? null); // barra de nivel con la XP ya sumada
    const achievements = ref(initial.achievements ?? []); // logros desbloqueados con la partida (CAP14-F01-AC05)

    // Cuenta atrás del tiempo de turno (CAP18-F02-AC04): solo muestra el plazo del servidor; un aviso perdido lo recoge la consulta de respaldo.
    const turnTime = useTurnTime({ countdown: initial.countdownSeconds ?? 15, onTick: () => sound.play('tick') });

    const s = () => state.value;
    // Con el turno y sin nada en vuelo. «Hay acciones legales» y no «hay `endTurn`»: en el tutorial el servidor solo ofrece la acción del
    // paso (CAP22-F01-AC02), que puede ser jugar una carta o atacar. Fuera del tutorial `endTurn` siempre está si es mi turno: no cambia.
    const myTurn = () => s().cur === me && !ui.busy && !s().over && !ui.anim && legal.value.length > 0;
    const canEndTurn = () => myTurn() && legal.value.some((a) => a.type === 'endTurn');

    const input = useTableInput({ state, legal, ui, compact, myTurn, dispatch, root, channel: me });
    const viewers = computed(() => s().channels.map((ch) => Math.max(0, ch.viewers)));
    // Pista corta del turno (CAP21-F02-AC02); el texto vive en describe.js.
    const hint = computed(() => turnHint({
        over: !!s().over, mine: s().cur === me, busy: ui.busy, friend, sel: ui.sel,
        needed: ui.sel?.type === 'hand' ? input.picksFor(ui.sel.idx) : 1, hasActions: legal.value.some((a) => a.type !== 'endTurn'),
    }));

    // Capa de tensión de la música cuando queda poca vida (un cuarto de los viewers máximos).
    const lowLife = () => Math.max(0, s().channels[me]?.viewers ?? MAX_VIEWERS) <= MAX_VIEWERS / 4;

    const flash = (set, uids) => {
        set.clear();
        uids.forEach((u) => set.add(u));
        later(() => set.clear(), 600);
    };

    function present(before, after, events, oldRects, origin = null) {
        const nameOf = makeNameOf(before, after, events, after.cards);
        logLines(events, nameOf, after.cards, me).forEach((text) => pushChat({ sys: true, text }));
        reactionsFor(events, nameOf, after.cards, me).forEach(react);
        if (events.some((e) => e.type === 'comeback' && e.channel === me)) later(() => fake(pick(DONATIONS), { don: true }), 300);

        if (after.over) music.stop();
        else music.setTension(lowLife());
        ui.history = pushHistory(ui.history, playsOf(events, after.cards));
        const visuals = visualsFor(events, after.cards, me);
        flash(ui.entered, visuals.entered);
        flash(ui.hit, visuals.hit);
        ui.prevViewers = before.channels.map((ch) => Math.max(0, ch.viewers));
        later(() => (ui.prevViewers = viewers.value.slice()), 1000);

        nextTick().then(() => {
            if (!root.value || !layer.value) return;
            // Las cartas se deslizan desde donde estaban (FLIP) y los efectos de cada evento se presentan uno tras otro (v0.6/60).
            flipCards(root.value, oldRects, { origin, entered: visuals.entered });
            playEventsInOrder(root.value, layer.value, events, after.cards, me, oldRects, { visualsFor }).catch(() => {});
            [...new Set([...visuals.sounds.filter((n) => n !== 'win' && n !== 'lose').slice(0, 3), ...visuals.sounds.filter((n) => n === 'win' || n === 'lose')])].forEach((name, i) => later(() => sound.play(name), i * 70));
            if (visuals.sounds.includes('win')) vibrate([40, 60, 40, 60, 120]);
            else if (visuals.sounds.includes('lose')) vibrate(250);
            else if (events.some((e) => e.type === 'damage' && e.target === 'face' && e.channel === me)) vibrate(visuals.shake ? 90 : 40);
        });
    }

    // Carta en escena (v0.6/63): la jugada del rival en grande, con sus objetivos marcados, hasta su tiempo o hasta un toque.
    let closeScene = null;
    function showScene(step) {
        const scene = sceneOf(step.events, withCards(step.view).cards, me);
        const ms = scene ? sceneMs(scene.kind) : 0;
        if (!scene || ms <= 0) return Promise.resolve();

        return new Promise((resolve) => {
            let timer = null;
            const close = () => {
                clearTimeout(timer);
                closeScene = null;
                ui.scene = null;
                ui.sceneTargets = new Set();
                resolve();
            };
            closeScene = close;
            ui.scene = { card: scene.card, channel: scene.channel, kind: scene.kind };
            ui.sceneTargets = new Set(scene.targets);
            timer = setTimeout(close, ms);
        });
    }

    /**
     * Aplica una respuesta del servidor: nuevo estado visible y animación de sus eventos. Con `steps` (CAP11-F01-AC15) los
     * eventos de la acción del jugador se presentan primero y después cada acción de la IA con su estado visible, a su ritmo.
     */
    async function apply(response, oldRects, { prior = null, origin = null } = {}) {
        const before = prior ?? s();
        legal.value = response.legalActions;
        seq = response.seq;
        if (response.view.over) turnTime.set(null);
        else if (response.turnEndsIn !== undefined) turnTime.set(response.turnEndsIn);
        if (response.tutorial) tutorial.value = response.tutorial;
        if (response.tutorialPack) tutorialPack.value = response.tutorialPack;
        if (response.reward) reward.value = response.reward;
        if (response.xp != null) xp.value = response.xp;
        if (response.levelUp) levelUp.value = response.levelUp;
        if (response.summary) summary.value = response.summary;
        if (response.progress) progress.value = response.progress;
        if (response.achievements?.length) achievements.value = response.achievements;
        ui.sel = null;
        if (response.view.over) ui.peek = null;
        if (!hasSteps(response)) {
            state.value = withCards(response.view);
            present(before, s(), allEvents(response), oldRects, origin);

            return;
        }
        ui.thinking = true;
        try {
            present(before, before, response.events, oldRects, origin);
            await playSteps(response.steps, {
                me,
                alive: () => !unmounted,
                scene: showScene,
                announce: (attacker, target) => (root.value ? markAttack(root.value, attacker, target) : null),
                lunge: (attacker, target) => (root.value ? lunge(root.value, attacker, target) : Promise.resolve()),
                show: (step) => {
                    const prev = s();
                    const rects = root.value ? captureRects(root.value) : {};
                    state.value = withCards(step.view);
                    present(prev, s(), step.events, rects);
                },
            });
        } catch {
            // Un fallo de animación no debe dejar la pantalla en un estado visible intermedio: abajo se pinta el final.
        } finally {
            ui.thinking = false;
            closeScene?.();
            state.value = withCards(response.view);
        }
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
        const prior = s();
        const optimistic = action.type === 'play' ? playNow(action, oldRects) : null;
        ui.busy = true;
        try {
            const response = await sendOnce(action);
            // Si una resincronización ya llevó la pantalla más allá (llegó antes que esta respuesta), el estado no retrocede.
            if (response.seq > seq) {
                optimistic?.fly.done();
                await apply(response, oldRects, { prior, origin: optimistic?.origin ?? null });
            } else if (optimistic) giveBack(optimistic);
        } catch (error) {
            const data = error?.response?.data;
            // 409: la partida ya iba por otro punto (otra pestaña o un reintento): se retoma desde el estado del servidor.
            if (error?.response?.status === 409 && data?.view) {
                optimistic?.fly.done();
                await apply({ ...data, events: [], steps: [] }, {});
            } else {
                if (optimistic) giveBack(optimistic);
                ui.sel = null;
                pushChat({ sys: true, text: 'No se ha podido aplicar, inténtalo de nuevo.' });
            }
        } finally {
            ui.busy = false;
        }
    }

    /**
     * Respuesta inmediata (v0.6/60): la carta sale de la mano y vuela a la mesa en cuanto se suelta, antes de la respuesta.
     * Solo es presentación: el estado de verdad sigue siendo el del servidor y `giveBack` lo devuelve si la rechaza.
     */
    function playNow(action, oldRects) {
        const before = s();
        const entry = before.channels[me].hand[action.handIndex];
        if (!entry) return null;
        const fly = flyToBoard(root.value, layer.value, oldRects[`h${entry.cid}`]);
        state.value = { ...before, channels: before.channels.map((ch, i) => (i === me ? { ...ch, hand: ch.hand.filter((_, k) => k !== action.handIndex), handCount: ch.handCount - 1 } : ch)) };
        ui.sel = null;

        return { before, fly, origin: fly.target ?? oldRects[`h${entry.cid}`] ?? null };
    }

    /** El servidor la ha rechazado: la carta vuelve a la mano con la animación al revés y el estado es el de antes. */
    function giveBack({ before, fly }) {
        const rects = root.value ? captureRects(root.value) : {};
        state.value = before;
        fly.back();
        nextTick().then(() => root.value && flipCards(root.value, rects));
    }

    /** La acción del rival llegada por websocket: sus pasos se reproducen como el turno de la IA y se bloquea la mesa mientras (CAP18-F02-AC02). */
    async function playRival(message) {
        const oldRects = root.value ? captureRects(root.value) : {};
        const view = message.steps[message.steps.length - 1].view;
        ui.busy = true;
        try {
            await apply({ seq: message.seq, events: [], steps: message.steps, view, legalActions: message.legalActions ?? [], over: view.over, turnEndsIn: message.turnEndsIn }, oldRects);
        } finally {
            ui.busy = false;
        }
    }

    /** Reproduce el primer turno de la IA sobre la vista previa; al acabar queda el estado visible real (CAP11-F01-AC16). */
    async function playOpening() {
        markOpeningPlayed(matchId);
        ui.busy = true;
        try {
            await apply({ seq: initial.seq, events: [], steps: initial.steps, view: initial.view, legalActions: initial.legalActions, over: initial.over, turnEndsIn: initial.turnEndsIn }, {});
        } finally {
            ui.busy = false;
        }
    }

    /** Recarga el estado visible del servidor y lo deja como único estado (sin animar): hueco de `seq`, reconexión o recarga. */
    async function resyncFromServer() {
        const data = await fetchView?.();
        if (!data || data.seq <= seq) return;
        await apply({ ...data, events: [], steps: [] }, {});
    }

    const feed = createRivalFeed({ seq: () => seq, play: playRival, resync: resyncFromServer });
    let stopListening = () => {};
    const poll = createSeqPoll({ fetchSeq: () => fetchSeq(), seq: () => seq, resync: () => feed.resync(), active: () => !s().over, busy: () => ui.busy });

    const endTurn = () => canEndTurn() && dispatch({ type: 'endTurn' });

    // Un clic en cualquier sitio salta la animación en curso (v0.6/01).
    const skipAnimation = () => {
        closeScene?.();
        useAnimations().skip();
    };
    const toggleSound = () => (sfxOn.value = sound.toggle());

    onMounted(() => {
        mq.addEventListener?.('change', onMq);
        if (!s().over) music.play('partida', { tension: lowLife() });
        document.addEventListener('keydown', input.onKey);
        const first = s().firstChannel;
        pushChat({ sys: true, text: first === me ? 'Nueva partida. Empiezas tú.' : 'Nueva partida. Empieza el rival: tú robas una carta extra y recibes un Twitch.' });
        fake(pick(['empieza el directo POG', 'VAMOOOS', 'llego justo', 'a por la W']));
        present(s(), s(), opening ? initial.events : allEvents(initial), {});
        if (opening) playOpening();
        else if (!s().over) turnTime.set(initial.turnEndsIn ?? null);
        if (friend) stopListening = listenRival({ echo, userId, matchId, feed });
        if (friend && fetchSeq) poll.start();
    });
    onBeforeUnmount(() => {
        unmounted = true;
        closeScene?.();
        music.stop();
        stopListening();
        poll.stop();
        mq.removeEventListener?.('change', onMq);
        document.removeEventListener('keydown', input.onKey);
        input.cancelPress();
        input.endHold();
    });

    return {
        state, ui, turnTime, tutorial, tutorialPack, resync: resyncFromServer, reward, xp, levelUp, summary, progress, achievements, chat, sfxOn, compact, hint, viewers, myTurn, canEndTurn, noMoves: input.noMoves, endTurn, sendChat, toggleSound, skipAnimation,
        validTargets: input.validTargets, canPlayCard: input.canPlayCard, canDrop: input.canDrop, canAttackUnit: input.canAttackUnit,
        closePeek: input.closePeek, peekSelected: input.peekSelected, playPeeked: input.playPeeked, onTableClick: input.onTableClick,
        onPointerDown: input.onPointerDown, onPointerMove: input.onPointerMove, onPointerUp: input.onPointerUp, onPointerCancel: input.onPointerCancel, cancelPress: input.cancelPress,
    };
}
