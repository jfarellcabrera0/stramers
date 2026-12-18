<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { useCountUp } from '@/Game/ui/useCountUp.js';

// Los bits de un canal como fila de gemas: «BITS 5/8» (diseño «Partida y game feel», v0.6/27).
const props = defineProps({
    bits: { type: Number, required: true },
    maxBits: { type: Number, required: true },
    tut: { type: String, default: null }, // ancla del tutorial
});

// El número cuenta hasta su valor (v0.6/60); las gemas muestran el valor real.
const shownBits = useCountUp(() => props.bits);

const gems = computed(() => {
    const total = Math.max(props.maxBits, props.bits);

    return Array.from({ length: total }, (_, i) => (i < props.bits ? (i >= props.maxBits ? 'on bonus' : 'on') : ''));
});
</script>

<template>
    <span class="chip bits" :data-tut="tut" :title="`Bits: ${bits} de ${maxBits}`">
        <PixelIcon name="bits" :size="14" /><span class="bits-label">BITS</span>&nbsp;<b data-testid="bits">{{ shownBits }}/{{ maxBits }}</b>
        <span class="gems" aria-hidden="true"><span v-for="(kind, i) in gems" :key="i" class="gem" :class="kind"></span></span>
    </span>
</template>
