<script setup>
import { ref } from 'vue';

const props = defineProps({ card: Object });
const emit = defineEmits(['remove']);

const RARITY = { comun: 'Común', rara: 'Rara', epica: 'Épica', legendaria: 'Legendaria' };
const SWIPE = 40;

// Deslizar a la izquierda enseña QUITAR; la carta solo sale al tocarlo. Sin animación: respeta prefers-reduced-motion.
const revealed = ref(false);
let startX = null;
const down = (e) => (startX = e.clientX);
const up = (e) => {
    if (startX === null) return;
    const dx = e.clientX - startX;
    startX = null;
    if (dx <= -SWIPE) revealed.value = true;
    else if (dx >= SWIPE) revealed.value = false;
};
</script>

<template>
    <li
        class="flex items-center gap-2 border-[2px] border-line bg-panel-2 px-2"
        data-testid="deck-row"
        :data-cost="Math.min(Math.max(card.cost, 1), 7)"
        style="touch-action: pan-y"
        @pointerdown="down"
        @pointerup="up"
        @pointercancel="startX = null"
    >
        <span class="w-6 font-display text-[10px] text-live">{{ card.cost }}</span>
        <span class="min-h-[44px] flex-1 truncate leading-[44px]">{{ card.name }}</span>
        <span class="text-[18px] text-muted">{{ RARITY[card.rarity] ?? card.rarity }}</span>
        <span class="text-[18px] text-muted">Nº {{ card.id }}</span>
        <button v-if="revealed" type="button" class="min-h-[44px] bg-live px-3 font-display text-[10px] text-white" data-testid="remove" :aria-label="`Quitar ${card.name}`" @click="emit('remove', card)">
            QUITAR
        </button>
    </li>
</template>
