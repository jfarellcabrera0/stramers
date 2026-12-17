<script setup>
import { computed, onUnmounted, reactive, ref } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Card from '@/Components/Card/Card.vue';
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import RevealFx from '@/Components/Shop/RevealFx.vue';
import { sound } from '@/Game/ui/sound.js';
import { useAnimations } from '@/Game/ui/useAnimations.js';
import { flipDuration, visibleEffect } from '@/Components/Shop/revealEffects.js';

// Apertura del sobre (v0.6/05, sobre v0.1/12): el sobre tiembla, se rasga y deja las cartas boca abajo; cada una se gira
// al pulsarla con un efecto según su rareza. Consume la respuesta de POST /tienda/sobres/{type} sin cambiarla:
// el reparto lo hace el servidor y aquí solo se presenta (CAP05-F02).
const props = defineProps({
    pack: { type: String, required: true },
    cards: { type: Array, required: true },
    balance: { type: Number, required: true },
    closable: { type: Boolean, default: true }, // sin «Continuar» cuando lo cierra quien lo aloja (el tutorial, CAP22-F01-AC04)
    canOpenAnother: { type: Boolean, default: false }, // quedan monedas para otro sobre del mismo tipo
    remaining: { type: Number, default: 0 }, // cuántos sobres más del mismo tipo da el saldo («te quedan n»)
});

const emit = defineEmits(['close', 'again', 'collection']);

const anim = useAnimations();
const RARITY_SOUND = { comun: 'plop', rara: 'ding', epica: 'acorde', legendaria: 'fanfarria' };
const TEAR_MS = 700; // temblor + rasgado + destello

const phase = ref('sealed'); // sealed → tearing → open
const revealed = reactive(new Set());
const fxBySlot = reactive({}); // i → efecto visible mientras dura
const flash = ref(false);
const slots = ref([]);
const timers = new Set();

const finished = computed(() => revealed.size >= props.cards.length);
const later = (fn, ms) => {
    const t = setTimeout(() => { timers.delete(t); fn(); }, ms);
    timers.add(t);
};

// Las cartas también se giran solas a los 600 ms de la anterior (CAP05-F02-AC07); el temporizador es aparte para que un clic
// que salta la animación no lo cancele.
const AUTO_REVEAL_MS = 600;
let autoTimer = null;
const scheduleAuto = () => {
    clearTimeout(autoTimer);
    if (phase.value === 'open' && !finished.value) {
        autoTimer = setTimeout(() => reveal(props.cards.findIndex((_, i) => !revealed.has(i))), AUTO_REVEAL_MS);
    }
};
onUnmounted(() => { timers.forEach(clearTimeout); clearTimeout(autoTimer); });

const openPack = () => {
    if (phase.value !== 'sealed') return;
    if (anim.reducedMotion) { phase.value = 'open'; scheduleAuto(); return; }
    phase.value = 'tearing';
    sound.play('temblor');
    later(() => sound.play('rasgado'), 400);
    later(() => sound.play('destello'), 600);
    later(() => { phase.value = 'open'; scheduleAuto(); }, TEAR_MS);
};

// Deslizar hacia arriba sobre el sobre lo abre, como tocarlo o pulsar ABRIR SOBRE (apertura móvil, GAP-095).
const SWIPE_PX = 40;
let swipeY = null;
const swipeStart = (e) => { swipeY = e.clientY; };
const swipeEnd = (e) => {
    const up = swipeY !== null && swipeY - e.clientY >= SWIPE_PX;
    swipeY = null;
    if (up) openPack();
};

const clearFx = () => {
    Object.keys(fxBySlot).forEach((k) => delete fxBySlot[k]);
    flash.value = false;
};

// Un clic en cualquier sitio salta la animación en curso: el estado final (cartas giradas) ya está puesto.
const skipAnimation = () => {
    anim.skip();
    timers.forEach(clearTimeout);
    timers.clear();
    if (phase.value === 'tearing') { phase.value = 'open'; scheduleAuto(); }
    clearFx();
};

const reveal = (i) => {
    if (phase.value !== 'open' || revealed.has(i)) return;
    revealed.add(i);
    scheduleAuto();
    const rarity = props.cards[i].card.rarity;
    sound.play(RARITY_SOUND[rarity] ?? 'plop');
    const fx = visibleEffect(rarity, anim.reducedMotion);
    if (fx.pop || fx.halo || fx.ring || fx.wave || fx.particles || fx.rays) fxBySlot[i] = { rarity, fx };
    if (fx.flash) flash.value = true;
    if (anim.reducedMotion) return;
    const el = slots.value[i];
    anim.play('flip', el, {
        frames: [{ transform: 'rotateY(90deg)' }, { transform: 'rotateY(0)' }],
        duration: flipDuration(rarity),
        parallel: true,
    }).then(async () => {
        if (fx.shake) anim.play('shake', el, { px: fx.shake, parallel: true });
        if (fx.hitstop) await anim.play('hitstop', el, { duration: fx.hitstop });
    });
    later(() => { delete fxBySlot[i]; flash.value = false; }, 900);
};

const revealAll = () => props.cards.forEach((_, i) => reveal(i));

const label = (item) => (item.isNew ? 'Nueva' : `Repetida: +${item.coins} monedas`);
</script>

<template>
    <Panel class="mb-4" data-testid="reveal" @click.capture="skipAnimation">
        <h2 class="font-display uppercase text-[11px]">Sobre {{ pack }}</h2>

        <div v-if="phase !== 'open'" class="mt-3 flex flex-col items-center gap-2">
            <button
                type="button"
                class="sealed"
                :class="{ tearing: phase === 'tearing' }"
                data-testid="sealed"
                aria-label="Abrir el sobre"
                @click="openPack"
                @pointerdown="swipeStart"
                @pointerup="swipeEnd"
            >
                <PackSleeve />
            </button>
            <p class="font-display text-[10px]">PULSA PARA ABRIR</p>
            <PixelButton v-if="phase === 'sealed'" primary data-testid="open-pack" @click="openPack">ABRIR SOBRE</PixelButton>
        </div>

        <template v-else>
            <p class="mt-2 text-muted">Pulsa cada carta para darle la vuelta</p>
            <div class="mt-2 flex gap-1" data-testid="progress" role="progressbar" aria-valuemin="0" :aria-valuemax="cards.length" :aria-valuenow="revealed.size">
                <span v-for="(_, i) in cards" :key="i" class="mark" :class="{ done: i < revealed.size }" data-testid="progress-mark"></span>
            </div>
            <div v-if="!finished" class="mt-2">
                <PixelButton data-testid="reveal-all" @click="revealAll">REVELAR TODAS</PixelButton>
            </div>
        </template>

        <div v-show="phase === 'open'" class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(136px,1fr))] items-start justify-items-center gap-3">
            <div v-for="(item, i) in cards" :key="i" class="slot text-center" :data-testid="`slot-${i}`">
                <div v-if="revealed.has(i)" :ref="(el) => (slots[i] = el)" class="face relative" data-testid="face-up" :class="{ pop: fxBySlot[i]?.fx.pop }">
                    <Card :card="item.card" />
                    <RevealFx v-if="fxBySlot[i] && !fxBySlot[i].fx.pop" :rarity="fxBySlot[i].rarity" :fx="fxBySlot[i].fx" />
                    <p
                        class="mt-1 font-display text-[10px]"
                        :class="item.isNew ? 'text-ok' : 'text-coin'"
                        data-testid="label"
                    >
                        {{ label(item) }}
                    </p>
                </div>
                <button
                    v-else
                    type="button"
                    class="card-back"
                    :aria-label="`Girar la carta ${i + 1}`"
                    data-testid="face-down"
                    @click="reveal(i)"
                >
                    ?
                </button>
            </div>
        </div>

        <div v-if="flash" class="flash" data-testid="flash" aria-hidden="true"></div>

        <div v-if="finished" class="mt-4" data-testid="final">
            <p class="text-muted">Saldo: <span class="text-coin" data-testid="balance">{{ balance }}</span> monedas</p>
            <div v-if="closable" class="mt-3 flex flex-wrap gap-2">
                <PixelButton v-if="canOpenAnother" primary data-testid="open-another" @click="emit('again')">ABRIR OTRO SOBRE<span data-testid="remaining"> (te quedan {{ remaining }})</span></PixelButton>
                <PixelButton :primary="!canOpenAnother" @click="emit('close')">Continuar</PixelButton>
                <PixelButton data-testid="to-collection" @click="emit('collection')">A LA COLECCIÓN</PixelButton>
            </div>
        </div>
    </Panel>
</template>

<style scoped>
.sealed { background: none; border: 0; padding: 0; touch-action: none; max-width: 100%; }
.sealed.tearing { animation: tremble 0.4s steps(4), tear 0.3s 0.4s steps(3) forwards; }
.card-back {
    display: grid;
    place-items: center;
    width: 136px;
    min-height: 224px; /* como la carta (v0.4/10) para que no salte al girarla */
    background: repeating-linear-gradient(45deg, var(--panel-2), var(--panel-2) 8px, var(--panel) 8px, var(--panel) 16px);
    border: 3px solid var(--line);
    box-shadow: 3px 3px 0 var(--shadow);
    color: var(--muted);
    font-family: 'Press Start 2P', monospace;
    font-size: 20px;
    touch-action: manipulation;
}
.mark { width: 24px; height: 8px; border: 2px solid var(--line); background: var(--panel); }
.mark.done { background: var(--coin, #ffd86b); }
.pop { animation: pop 0.14s steps(3); }
.flash { position: fixed; inset: 0; z-index: 60; pointer-events: none; background: #ffd86b; animation: flash 0.6s steps(5) forwards; }
@keyframes tremble { 25% { transform: translateX(-4px) rotate(-2deg); } 75% { transform: translateX(4px) rotate(2deg); } }
@keyframes tear { to { transform: scale(1.3); opacity: 0; filter: brightness(2.5); } }
@keyframes pop { 50% { transform: scale(1.15); } }
@keyframes flash { 0% { opacity: 0.9; } 100% { opacity: 0; } }
@media (prefers-reduced-motion: reduce) {
    .sealed.tearing, .pop, .flash { animation: none; }
}
</style>
