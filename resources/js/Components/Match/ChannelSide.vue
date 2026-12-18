<script setup>
import { computed } from 'vue';
import { MAX_VIEWERS } from '@/Game/engine/constants.js';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import UnitCard from './UnitCard.vue';
import BitsGems from './BitsGems.vue';
import { useCountUp } from '@/Game/ui/useCountUp.js';

// Un canal: su retrato con los viewers (el público), los bits, la mano y el mazo, y su mesa.
const props = defineProps({
    channel: { type: Object, required: true },
    mine: { type: Boolean, default: false },
    cards: { type: Object, required: true }, // cartas del motor por slug
    arts: { type: Object, required: true }, // imagen de cada carta por slug
    viewers: { type: Number, required: true },
    prevViewers: { type: Number, required: true },
    faceTarget: { type: Boolean, default: false },
    targets: { type: Set, required: true },
    entered: { type: Set, required: true },
    hit: { type: Set, required: true },
    selectedUnit: { type: Number, default: null },
    canAttack: { type: Function, required: true },
    interactive: { type: Boolean, default: false },
    drop: { type: Boolean, default: false }, // hay una carta elegida que se juega tocando la mesa (móvil)
    dropClass: { type: [Array, Object], default: () => [] }, // zona de soltado de la mesa propia (v0.6/02)
    ghost: { type: Object, default: null }, // carta que quedaría en la mesa si se suelta ahora
    label: { type: String, default: null }, // nick del rival en una partida entre amigos
    bitsInDock: { type: Boolean, default: false }, // los bits propios se pintan en el dock de la mano, no en el retrato
});

// Los viewers cuentan hasta su nuevo valor (v0.6/60).
const shownViewers = useCountUp(() => props.viewers);

// Vida del canal: sus viewers sobre los iniciales (v0.6/27).
const life = computed(() => Math.max(0, Math.min(100, Math.round((props.viewers / MAX_VIEWERS) * 100))));
// Huecos libres de la mesa propia, hasta 5 unidades.
// Solo se marcan cuando hay una carta que se puede jugar en ellos (v0.6/53); si no, la mesa son solo cartas.
const slots = computed(() => (props.drop ? Math.max(0, 5 - props.channel.board.length - (props.ghost ? 1 : 0)) : 0));
// Reversos: la mano del rival (la mía se ve entera) y el mazo, como en el diseño.
const handBacks = computed(() => (props.mine ? 0 : Math.min(props.channel.handCount, 10)));
const deckBacks = computed(() => Math.min(props.channel.deckCount, 3));
</script>

<template>
    <div class="side">
        <div v-if="mine" class="board" :class="[dropClass, { 'drop-active': drop }]" data-drop="board" data-tut="board" :aria-label="drop ? 'Toca la mesa para jugar la carta' : undefined">
            <UnitCard
                v-for="unit in channel.board" :key="unit.uid" :unit="unit" :card="cards[unit.id]" :art="arts[unit.id]"
                :entering="entered.has(unit.uid)" :hit="hit.has(unit.uid)"
                :ready="interactive && canAttack(unit)" :selected="selectedUnit === unit.uid" :target="targets.has(unit.uid)"
            />
            <div v-if="ghost" class="drop-ghost" data-testid="drop-ghost" aria-hidden="true">{{ ghost.name }}</div>
            <span v-for="n in slots" :key="`slot${n}`" class="slot" aria-hidden="true"></span>
            <p v-if="drop" class="slot-hint" data-testid="slot-hint">Toca el hueco para jugarla</p>
        </div>

        <div class="bar">
            <div
                class="portrait" :class="{ target: faceTarget }" :data-key="`face${channel.index}`" :data-tut="mine ? 'viewers' : 'rival-viewers'"
                :data-face="faceTarget ? 1 : undefined" :tabindex="faceTarget ? 0 : undefined" :role="faceTarget ? 'button' : undefined"
            >
                <div class="avatar">{{ mine ? 'TÚ' : label ? label.slice(0, 2).toUpperCase() : 'IA' }}</div>
                <div class="who-box">
                    <div class="who">{{ mine ? 'Tu canal' : label ? `Canal de ${label}` : 'IA' }}</div>
                    <div class="count"><span class="rec"></span><span class="heart"><PixelIcon name="viewers" :size="16" /></span><span data-testid="viewers">{{ shownViewers }}</span><small>{{ viewers === 1 ? 'viewer' : 'viewers' }}</small></div>
                    <div class="life" role="presentation"><div class="life-fill" data-testid="life" :style="{ width: `${life}%` }"></div></div>
                </div>
            </div>
            <div class="backs" aria-hidden="true">
                <span v-if="handBacks" class="hand-backs" data-testid="hand-backs"><span v-for="n in handBacks" :key="`hb${n}`" class="back"></span></span>
                <span class="deck-backs" data-testid="deck-backs"><span v-for="n in deckBacks" :key="`db${n}`" class="back"></span></span>
            </div>
            <div class="meta">
                <BitsGems v-if="!(mine && bitsInDock)" :bits="channel.bits" :max-bits="channel.maxBits" :tut="mine ? 'bits' : 'rival-bits'" />
                <span class="chip">Mano <b>{{ channel.handCount }}</b></span>
                <span class="chip">Mazo <b>{{ channel.deckCount }}</b></span>
                <span v-if="channel.fallen.length" class="chip" title="Creadores caídos en esta partida">Caídos <b>{{ channel.fallen.length }}</b></span>
            </div>
        </div>

        <div v-if="!mine" class="board" data-tut="rival-board">
            <UnitCard
                v-for="unit in channel.board" :key="unit.uid" :unit="unit" :card="cards[unit.id]" :art="arts[unit.id]"
                :entering="entered.has(unit.uid)" :hit="hit.has(unit.uid)" :target="targets.has(unit.uid)"
            />
        </div>
    </div>
</template>
