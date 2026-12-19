<script setup>
import '../../../css/match.css';
import '../../../css/match-design.css';
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { getEcho } from '@/echo';
import { coachFor } from '@/Game/tutorial/coach.js';
import { reloadView } from '@/Game/ui/reloadView.js';
import { findUnit } from '@/Game/engine/index.js';
import { placePreview } from '@/Game/ui/hoverPlacement.js';
import { useMatch } from '@/Game/ui/useMatch.js';
import { clock, usePresence } from '@/Game/ui/usePresence.js';
import { splitEmotes } from '@/Game/ui/chat.js';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import MatchCard from '@/Components/Match/MatchCard.vue';
import BitsGems from '@/Components/Match/BitsGems.vue';
import ChannelSide from '@/Components/Match/ChannelSide.vue';
import StreamChat from '@/Components/Match/StreamChat.vue';
import StageTile from '@/Components/Match/StageTile.vue';
import CardPeek from '@/Components/Match/CardPeek.vue';
import AttackTrail from '@/Components/Match/AttackTrail.vue';
import TurnCountdown from '@/Components/Match/TurnCountdown.vue';
import Coachmark from '@/Components/Tutorial/Coachmark.vue';
import TutorialDone from '@/Components/Tutorial/TutorialDone.vue';
import EndOverlay from '@/Components/Match/EndOverlay.vue';
import InvitationNotice from '@/Components/Invitations/InvitationNotice.vue';
import { syncFromProps } from '@/Components/Invitations/useInvitations.js';

// Partida dirigida por el servidor (ADR-0006), contra la IA o entre amigos (ADR-0008): la pantalla recibe el estado visible de
// su canal, nunca la semilla ni la mano del rival.
const props = defineProps({
    matchId: { type: Number, required: true },
    seq: { type: Number, required: true },
    view: { type: Object, required: true },
    legalActions: { type: Array, required: true },
    events: { type: Array, default: () => [] },
    steps: { type: Array, default: () => [] }, // primer turno de la IA, paso a paso (CAP11-F01-AC16)
    initialView: { type: Object, default: null }, // lo que se veía antes de ese turno
    difficulty: { type: String, default: 'normal' },
    tutorial: { type: Object, default: null }, // solo el tutorial: { step, total, done } (CAP22-F01-AC02, v0.4/07)
    tutorialPack: { type: Object, default: null }, // sobre Normal gratis ya abierto por el servidor al terminar el tutorial la primera vez (CAP22-F01-AC04)
    turnEndsIn: { type: Number, default: null }, // ms que quedan del turno según la hora del servidor (entre amigos; CAP18-F02-AC04)
    countdownSeconds: { type: Number, default: 15 }, // segundos finales con cuenta atrás
    channel: { type: Number, default: 0 }, // mi canal: 0 contra la IA; 0 o 1 entre amigos
    friend: { type: Boolean, default: false }, // partida entre amigos (dos personas)
    rivalAway: { type: Object, default: null }, // { secondsLeft } si el rival está desconectado (CAP18-F02-AC06)
    rivalNick: { type: String, default: null }, // nick del rival en una partida entre amigos
    rivalDeleted: { type: Boolean, default: false }, // su cuenta se borró: «Jugador eliminado», sin revancha (CAP18-F03-AC04)
    reward: { type: Object, default: null }, // { coins, dailyCapReached } si la partida ya terminó
    xp: { type: Number, default: null }, // XP ganada si la partida ya terminó (CAP13-F01-AC01)
    levelUp: { type: Object, default: null }, // niveles cruzados con la partida si ya terminó (CAP13-F01-AC03)
    achievements: { type: Array, default: () => [] }, // logros desbloqueados con la partida si ya terminó (CAP14-F01-AC05)
    summary: { type: Object, default: null }, // cifras de la partida si ya terminó (CAP23, v0.6/32)
    progress: { type: Object, default: null }, // barra de nivel si ya terminó
    arts: { type: Object, default: () => ({}) },
});

const root = ref(null);
const layer = ref(null);
const send = async (seq, action) => (await window.axios.post(route('match.act', props.matchId), { seq, action })).data;
const m = useMatch({
    initial: props, send, root, layer, channel: props.channel, friend: props.friend, matchId: props.matchId,
    userId: usePage().props.auth?.user?.id ?? null, echo: props.friend ? getEcho() : null, fetchView: () => reloadView(router),
    fetchSeq: async () => (await window.axios.get(route('match.show', props.matchId), { params: { seq: 1 }, headers: { Accept: 'application/json' } })).data.seq,
});
const userId = usePage().props.auth?.user?.id ?? null;
const presence = usePresence({
    beat: async () => (await window.axios.post(route('match.heartbeat', props.matchId))).data, echo: props.friend ? getEcho() : null, userId,
    matchId: props.matchId, initialAway: props.rivalAway, resync: m.resync, enabled: props.friend,
});
// Tutorial: los avisos informativos del paso se pasan con «Siguiente»; el paso de acción lo impone el servidor, no el aviso.
const introSeen = ref(0);
watch(() => m.tutorial.value?.step, () => (introSeen.value = 0));
// Sin aviso mientras algo se mueve o la hoja de carta está abierta (en móvil tocar una carta la abre y el aviso la oscurecería).
const coach = computed(() => (m.ui.busy || m.ui.anim || m.ui.peek ? null : coachFor(m.tutorial.value, introSeen.value, !!m.ui.sel)));
const me = props.channel;
const st = computed(() => m.state.value);
const arts = props.arts;

// Objetivos de la carta en escena (v0.6/63): llevan el mismo contorno que los objetivos válidos mientras dura.
const targets = computed(() => {
    const valid = st.value ? m.validTargets() : new Set();
    if (!m.ui.sceneTargets.size) return valid;

    return new Set([...valid, ...[...m.ui.sceneTargets].map((t) => (t === `face${1 - me}` ? 'face' : t))]);
});
const sceneCard = computed(() => (m.ui.scene ? st.value.cards[m.ui.scene.card] : null));
const historyOpen = ref(null);
const historyCard = computed(() => (historyOpen.value ? st.value.cards[historyOpen.value] : null));
const mine = computed(() => st.value.channels[me]);
const rival = computed(() => st.value.channels[1 - me]);
const rivalLabel = computed(() => (props.friend ? props.rivalNick ?? 'Rival' : 'IA'));
const selectedUnit = computed(() => (m.ui.sel?.type === 'unit' ? m.ui.sel.uid : null));
const interactive = computed(() => m.myTurn());
const lastChat = computed(() => [...m.chat.value].reverse().find((x) => !x.sys));

const unitInfo = (u) => {
    const out = [];
    const owner = st.value.channels.find((ch) => ch.board.includes(u));
    if (u.asleep && !u.building) out.push('Acaba de entrar: aún no puede atacar');
    if (u.attacked && owner && owner.index === st.value.cur) out.push('Ya ha atacado este turno');
    if (u.immune > 0) out.push(`Inmune (${u.immune} ${u.immune === 1 ? 'turno' : 'turnos'})`);
    if (u.stun || u.stunned) out.push('Aturdido');
    if (u.silenced) out.push('Silenciado: no tiene efectos');
    if (u.id === 'grefg' && !u.silenced) out.push(`Récord ${u.grefg}/3`);

    return { side: owner && owner.index !== me ? 'Rival' : 'Tuya', chips: out };
};

const inspectUnit = computed(() => (m.ui.inspect != null && st.value ? findUnit(st.value, m.ui.inspect) : null));
const peekUnit = computed(() => (m.ui.peek?.type === 'unit' ? findUnit(st.value, m.ui.peek.uid) : null));
const peekHand = computed(() => {
    if (m.ui.peek?.type !== 'hand') return null;
    const entry = mine.value.hand[m.ui.peek.idx];
    if (!entry) return null;
    const card = st.value.cards[entry.id];
    const ok = m.canPlayCard(m.ui.peek.idx);
    const bits = (n) => `${n} ${n === 1 ? 'bit' : 'bits'}`;
    let label = 'Jugar';
    if (!ok) {
        const missing = card.cost - mine.value.bits;
        label = !m.myTurn() ? 'Espera a tu turno' : card.cost > mine.value.bits ? `Te faltan ${bits(missing)}` : card.isUnit && mine.value.board.length >= 5 ? 'Tu mesa está llena' : 'No hay objetivos';
    }

    return { card, ok, label, cost: bits(card.cost), have: bits(mine.value.bits) };
});

// Zona de soltado (v0.6/02): se ilumina mientras se arrastra una carta que va a ella y, más fuerte, cuando la carta está encima.
const dropClass = (zone) => (m.ui.drag?.zone === zone ? ['drop-valid', { 'drop-over': m.ui.drag.over }] : []);
const ghost = computed(() => {
    const d = m.ui.drag;

    return d?.over && d.zone === 'board' ? st.value.cards[mine.value.hand[d.idx]?.id] ?? null : null;
});
const dragStyle = (i) => (m.ui.drag?.idx === i ? { transform: `translate(${m.ui.drag.dx}px, ${m.ui.drag.dy}px) rotate(${m.ui.drag.tilt}deg)` } : null);
const stage = computed(() => st.value.stage ?? null);
const stageCard = computed(() => (stage.value ? st.value.cards[stage.value.slug] : null));
const peekStage = ref(false);

// Vista previa flotante (v0.6/62): solo con ratón; capa fija junto a la carta, sin tocar la composición de la mesa.
const HOVER_SIZE = { w: 232, h: 330 };
const hover = ref(null); // { type: 'unit'|'hand', key, x, y }
const onHoverIn = (e) => {
    if (e.pointerType !== 'mouse' || m.ui.drag) return;
    const el = e.target.closest?.('[data-unit], [data-hand]');
    if (!el) return;
    const type = el.dataset.unit !== undefined ? 'unit' : 'hand';
    const key = +(type === 'unit' ? el.dataset.unit : el.dataset.hand);
    if (hover.value?.type === type && hover.value.key === key) return;
    hover.value = { type, key, ...placePreview(el.getBoundingClientRect(), HOVER_SIZE, { w: window.innerWidth, h: window.innerHeight }) };
};
const onHoverOut = (e) => {
    if (e.pointerType !== 'mouse') return;
    const to = e.relatedTarget?.closest?.('[data-unit], [data-hand]');
    if (!to) hover.value = null;
};
const hoverCard = computed(() => {
    const h = hover.value;
    if (!h || !st.value || m.ui.drag || m.ui.peek) return null;
    if (h.type === 'unit') {
        const u = findUnit(st.value, h.key);

        return u ? { card: st.value.cards[u.id], art: arts[u.id], atk: u.atk, hp: u.hp, text: u.silenced ? '(Silenciado)' : null } : null;
    }
    const entry = mine.value.hand[h.key];

    return entry ? { card: st.value.cards[entry.id], art: arts[entry.id] } : null;
});
const hoverStyle = computed(() => ({ left: `${hover.value.x}px`, top: `${hover.value.y}px` }));

const topCardName = computed(() => (m.summary.value?.topDamageSource ? st.value.cards[m.summary.value.topDamageSource]?.name ?? null : null));
const again = () => router.post(route('match.store'), { difficulty: props.difficulty });
// Revancha (CAP18-F03-AC03, GAP-060): el servidor decide a quién invita; aquí solo se pide y se muestra el motivo si no se pudo.
const rematch = ref({ busy: false, error: '' });
const askRematch = () => {
    rematch.value = { busy: true, error: '' };
    router.post(route('match.rematch', props.matchId), {}, {
        preserveState: true, preserveScroll: true, only: ['invitations', 'errors', 'flash'],
        // El POST redirige a la misma URL: Inertia no lanza `navigate`, así que «Esperando a …» se sincroniza aquí.
        onSuccess: (page) => syncFromProps(page.props.invitations),
        onError: (errors) => (rematch.value.error = errors.invitation ?? 'No se ha podido pedir la revancha. Inténtalo de nuevo.'),
        onFinish: () => (rematch.value.busy = false),
    });
};
const back = () => router.visit(route('menu'));
const skipTutorial = () => router.post(route('tutorial.skip'));
// «Salir» (CAP21-F02-AC01): con la partida en curso pide confirmar; salir no la termina, queda `started` y se retoma (CAP11-F01-AC10).
const confirmExit = ref(false);
const exit = () => (st.value.over || m.tutorial.value?.done ? back() : (confirmExit.value = true));
</script>

<template>
    <Head title="Partida" />

    <div v-if="st" class="match" data-testid="match">
        <div ref="root" class="wrap" @pointerdown.capture="m.skipAnimation">
            <header class="top">
                <button class="btn exit" data-testid="exit" @click="exit"><PixelIcon name="exit" :size="16" />Salir</button>
                <div class="top-title">
                    <div class="logo">STRAMERS <span class="live-dot">EN DIRECTO</span></div>
                    <div class="sub">{{ tutorial ? 'Tutorial' : friend ? `Tú contra ${rivalLabel}` : 'Tú contra la IA' }}</div>
                </div>
                <div class="ticker" role="button" aria-label="Ir al chat">
                    <template v-if="lastChat">
                        <span :style="{ color: lastChat.color }">{{ lastChat.user }}</span>{{ lastChat.don ? ' dona 1 bit' : '' }}:
                        <template v-for="(part, j) in splitEmotes(lastChat.text)" :key="j"><span v-if="part.emote" class="emote">{{ part.word }}</span><template v-else>{{ part.word }}</template>{{ ' ' }}</template>
                    </template>
                    <template v-else>El chat está entrando…</template>
                </div>
                <button class="btn sound" :aria-pressed="m.sfxOn.value" aria-label="Sonido" :title="m.sfxOn.value ? 'Sonido activado' : 'Sonido desactivado'" data-testid="sound" @click="m.toggleSound">
                    <PixelIcon :name="m.sfxOn.value ? 'sound' : 'mute'" :size="20" />
                </button>
            </header>

            <!-- «Saltar tutorial» visible mientras dura, salvo con la hoja de carta abierta (CAP22-F01-AC03, GAP-082): el servidor abandona la partida y lo marca saltado. -->
            <div v-if="tutorial && !m.tutorial.value?.done && !m.ui.peek" class="skip-tutorial">
                <button class="btn" data-testid="tutorial-skip" @click="skipTutorial">Saltar tutorial</button>
            </div>

            <div v-if="confirmExit && !st.over" class="exit-confirm" role="alertdialog" aria-label="Salir de la partida" data-testid="exit-confirm">
                <p>La partida sigue en curso. Podrás retomarla desde el menú.</p>
                <button class="btn primary" data-testid="exit-ok" @click="back">Salir</button>
                <button class="btn" data-testid="exit-stay" @click="confirmExit = false">Seguir jugando</button>
            </div>

            <p v-if="presence.away.value && !st.over" class="away" role="status" data-testid="away">
                Esperando a {{ rivalLabel }}… {{ clock(presence.away.value.secondsLeft) }}
            </p>

            <ol v-if="m.ui.history.length" class="play-history" data-testid="play-history" aria-label="Últimas jugadas">
                <li v-for="(p, i) in m.ui.history" :key="`${i}-${p.card}`">
                    <button
                        type="button" class="play-chip" :class="p.channel === me ? 'is-mine' : 'is-rival'" data-testid="play-history-item" :data-channel="p.channel"
                        @pointerenter="historyOpen = p.card" @pointerleave="historyOpen = null" @click.stop="historyOpen = historyOpen === p.card ? null : p.card"
                    >{{ st.cards[p.card]?.name ?? p.card }}</button>
                </li>
            </ol>

            <div class="stage">
                <section
                    id="table" class="table"
                    @click="m.onTableClick" @pointerdown="m.onPointerDown" @pointermove="m.onPointerMove"
                    @pointerup="m.onPointerUp" @pointercancel="m.onPointerCancel" @contextmenu.prevent
                    @pointerover="onHoverIn" @pointerout="onHoverOut" @pointerleave="hover = null"
                >
                    <ChannelSide
                        :channel="rival" :cards="st.cards" :arts="arts" :viewers="m.viewers.value[1 - me]" :prev-viewers="m.ui.prevViewers[1 - me]" :label="friend ? rivalLabel : null"
                        :face-target="targets.has('face')" :targets="targets" :entered="m.ui.entered" :hit="m.ui.hit" :can-attack="m.canAttackUnit"
                    />

                    <div v-if="stage" class="stage-strip">
                        <StageTile :stage="stage" :card="stageCard" :art="stage ? arts[stage.slug] : null" :me="me" @open="peekStage = true" />
                    </div>

                    <div class="mid" :class="dropClass('mid')" data-drop="mid">
                        <div class="status">
                            <div class="turn" data-testid="turn">Turno {{ st.turn }} · {{ st.cur === me ? (selectedUnit !== null ? 'Atacando' : 'Tu turno') : friend ? 'Turno del rival' : m.compact.value ? 'IA' : 'Turno de la IA' }}</div>
                            <div v-if="m.ui.thinking" class="thinking" data-testid="thinking" role="status">{{ friend ? `${rivalLabel} está jugando…` : 'La IA está pensando…' }}</div>
                            <div class="hint" data-testid="hint">{{ m.hint.value }}</div>
                            <button v-if="selectedUnit !== null" class="btn" data-testid="peek-selected" @click.stop="m.peekSelected">Ver</button>
                            <TurnCountdown v-if="m.turnTime.visible.value" :seconds="m.turnTime.seconds.value" :mine="st.cur === me" />
                        </div>
                        <div class="inspect" aria-live="polite">
                            <template v-if="inspectUnit">
                                <MatchCard :card="st.cards[inspectUnit.id]" :art="arts[inspectUnit.id]" :atk="inspectUnit.atk" :hp="inspectUnit.hp" :text="inspectUnit.silenced ? '(Silenciado)' : null" />
                                <div class="inspect-info">
                                    <span class="chip">{{ unitInfo(inspectUnit).side }}</span>
                                    <span class="chip">Daño <b>{{ inspectUnit.atk }}</b> · Vida <b>{{ inspectUnit.hp }}/{{ inspectUnit.maxHp }}</b></span>
                                    <span v-for="chip in unitInfo(inspectUnit).chips" :key="chip" class="chip">{{ chip }}</span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <ChannelSide
                        :channel="mine" mine :cards="st.cards" :arts="arts" :viewers="m.viewers.value[me]" :prev-viewers="m.ui.prevViewers[me]"
                        :targets="targets" :entered="m.ui.entered" :hit="m.ui.hit" :selected-unit="selectedUnit"
                        :can-attack="m.canAttackUnit" :interactive="interactive" :drop="m.canDrop()"
                        :drop-class="dropClass('board')" :ghost="ghost" bits-in-dock
                    />

                    <AttackTrail :from="selectedUnit" :targets="targets" :root="root" />

                    <div class="hand-wrap">
                        <div class="hand" data-testid="hand">
                            <MatchCard
                                v-for="(entry, i) in mine.hand" :key="entry.cid" :card="st.cards[entry.id]" :art="arts[entry.id]"
                                :class="[m.canPlayCard(i) ? 'playable' : 'unplayable', { selected: m.ui.sel?.type === 'hand' && m.ui.sel.idx === i, dragging: m.ui.drag?.idx === i }]"
                                :style="dragStyle(i)"
                                :data-hand="i" :data-key="`h${entry.cid}`" tabindex="0" role="button" :aria-label="`${st.cards[entry.id].name}, coste ${st.cards[entry.id].cost}`"
                            />
                            <span v-if="!mine.hand.length" class="sub">Sin cartas en la mano</span>
                        </div>
                    </div>

                    <!-- Mano, fin de turno y bits juntos, al alcance del pulgar (GAP-090). -->
                    <div class="dock">
                        <BitsGems :bits="mine.bits" :max-bits="mine.maxBits" tut="bits" />
                        <button id="endTurn" class="btn primary" :class="{ pulse: m.noMoves() }" :disabled="!m.canEndTurn()" data-testid="end-turn" @click.stop="m.endTurn">Fin de turno</button>
                    </div>
                </section>

                <StreamChat :messages="m.chat.value" :viewers="m.viewers.value[me]" @send="m.sendChat" />
            </div>

        </div>

        <div v-if="sceneCard" class="rival-scene" :class="`is-${m.ui.scene.kind}`" role="status" data-testid="scene" @click.stop="m.skipAnimation">
            <MatchCard :card="sceneCard" :art="arts[sceneCard.id]" />
        </div>
        <div v-if="historyCard && !sceneCard" class="rival-scene is-history" data-testid="history-card" aria-hidden="true">
            <MatchCard :card="historyCard" :art="arts[historyCard.id]" />
        </div>

        <div v-if="hoverCard" class="hover-preview" :style="hoverStyle" data-testid="hover-preview" aria-hidden="true">
            <MatchCard :card="hoverCard.card" :art="hoverCard.art" :atk="hoverCard.atk" :hp="hoverCard.hp" :text="hoverCard.text" />
        </div>

        <CardPeek v-if="peekStage && stageCard" @close="peekStage = false">
            <MatchCard :card="stageCard" :art="arts[stageCard.id]" />
            <div class="inspect-info">
                <span class="chip">Escenario {{ stage.owner === me ? 'tuyo' : 'del rival' }}</span>
            </div>
        </CardPeek>
        <CardPeek v-else-if="peekHand" :play-label="peekHand.label" :can-play="peekHand.ok" @close="m.closePeek" @play="m.playPeeked">
            <MatchCard :card="peekHand.card" :art="arts[peekHand.card.id]" />
            <div class="inspect-info">
                <span class="chip">Coste <b>{{ peekHand.cost }}</b></span>
                <span class="chip">Tienes <b>{{ peekHand.have }}</b></span>
            </div>
        </CardPeek>
        <CardPeek v-else-if="peekUnit" @close="m.closePeek">
            <MatchCard :card="st.cards[peekUnit.id]" :art="arts[peekUnit.id]" :atk="peekUnit.atk" :hp="peekUnit.hp" :text="peekUnit.silenced ? '(Silenciado)' : null" />
            <div class="inspect-info">
                <span class="chip">{{ unitInfo(peekUnit).side }}</span>
                <span class="chip">Daño <b>{{ peekUnit.atk }}</b> · Vida <b>{{ peekUnit.hp }}/{{ peekUnit.maxHp }}</b></span>
                <span v-for="chip in unitInfo(peekUnit).chips" :key="chip" class="chip">{{ chip }}</span>
            </div>
        </CardPeek>

        <Coachmark v-if="coach" :highlight="coach.highlight" :text="coach.text" :next="coach.next" @next="introSeen++" />
        <TutorialDone v-if="m.tutorial.value?.done" :pack="m.tutorialPack.value" @back="back" />
        <EndOverlay v-if="st.over" :result="st.over" :reason="st.overReason" :reward="m.reward.value" :xp="m.xp.value" :level-up="m.levelUp.value" :achievements="m.achievements.value" :summary="m.summary.value" :progress="m.progress.value" :rival-viewers="Math.max(0, rival.viewers)" :top-card-name="topCardName" :friend="friend" :rival-nick="rivalNick" :rival-deleted="rivalDeleted" :busy="rematch.busy" :error="rematch.error" @again="again" @rematch="askRematch" @back="back" />
        <InvitationNotice v-if="friend && st.over" />
        <div id="fxLayer" ref="layer" aria-hidden="true"></div>
    </div>
</template>
