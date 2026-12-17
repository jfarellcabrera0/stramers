<script setup>
import { computed } from 'vue';
import { person, viewerVariant } from '@/Game/ui/crowd.js';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import UnitCard from './UnitCard.vue';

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
});

const crowd = computed(() =>
    Array.from({ length: 20 }, (_, i) => {
        const on = i < props.viewers;

        return { i, on, leaving: !on && i < props.prevViewers, src: person(viewerVariant(i, props.viewers, props.channel.ai)) };
    }),
);
const pips = computed(() => {
    const total = Math.max(props.channel.maxBits, props.channel.bits);

    return Array.from({ length: total }, (_, i) => (i < props.channel.bits ? (i >= props.channel.maxBits ? 'bonus' : 'on') : ''));
});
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
            <span v-else-if="!channel.board.length" class="empty">Tu mesa está vacía</span>
        </div>

        <div class="bar">
            <div
                class="portrait" :class="{ target: faceTarget }" :data-key="`face${channel.index}`" :data-tut="mine ? 'viewers' : 'rival-viewers'"
                :data-face="faceTarget ? 1 : undefined" :tabindex="faceTarget ? 0 : undefined" :role="faceTarget ? 'button' : undefined"
            >
                <div class="avatar">{{ mine ? 'TÚ' : label ? label.slice(0, 2).toUpperCase() : 'IA' }}</div>
                <div>
                    <div class="who">{{ mine ? 'Tu canal' : label ? `Canal de ${label}` : 'Canal rival' }}</div>
                    <div class="count"><span class="rec"></span><PixelIcon name="viewers" :size="16" /><span data-testid="viewers">{{ viewers }}</span><small>{{ viewers === 1 ? 'viewer' : 'viewers' }}</small></div>
                    <div class="crowd" aria-hidden="true">
                        <img v-for="v in crowd" :key="v.i" class="viewer" :class="{ leaving: v.leaving, off: !v.on }" :src="v.src" alt="" />
                    </div>
                </div>
            </div>
            <div class="meta">
                <span class="chip bits" :data-tut="mine ? 'bits' : 'rival-bits'" :title="`Bits: ${channel.bits} de ${channel.maxBits}`">
                    <PixelIcon name="bits" :size="14" /><b data-testid="bits">{{ channel.bits }}/{{ channel.maxBits }}</b>&nbsp;bits&nbsp;<span v-for="(kind, i) in pips" :key="i" class="pip" :class="kind"></span>
                </span>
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
            <span v-if="!channel.board.length" class="empty">Mesa rival vacía</span>
        </div>
    </div>
</template>
