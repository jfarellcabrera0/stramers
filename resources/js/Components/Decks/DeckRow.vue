<script setup>
import { ref } from 'vue';

const props = defineProps({ card: Object });
const emit = defineEmits(['remove']);

const RARITY = { comun: 'Común', rara: 'Rara', epica: 'Épica', legendaria: 'Legendaria' };
const DIAMOND = { comun: 'bg-muted', rara: 'bg-action', epica: 'bg-live', legendaria: 'bg-ok' };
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
        <span class="flex h-6 w-6 shrink-0 items-center justify-center border-[2px] border-action bg-panel font-display text-[10px] text-action" data-testid="row-cost">{{ card.cost }}</span>
        <span class="min-h-[40px] min-w-0 flex-1 truncate leading-[40px]" data-testid="row-name">{{ card.name }}</span>
        <span class="h-2.5 w-2.5 shrink-0 rotate-45" :class="DIAMOND[card.rarity] ?? 'bg-muted'" data-testid="row-rarity" :title="RARITY[card.rarity] ?? card.rarity" role="img" :aria-label="RARITY[card.rarity] ?? card.rarity"></span>
        <span class="shrink-0 border-[2px] border-line bg-panel px-1 font-display text-[10px]" data-testid="row-count">×1</span>
        <button v-if="revealed" type="button" class="min-h-[44px] border-[2px] border-line bg-panel-2 px-3 font-display text-[10px] text-text" data-testid="remove" :aria-label="`Quitar ${card.name}`" @click="emit('remove', card)">
            QUITAR
        </button>
    </li>
</template>
