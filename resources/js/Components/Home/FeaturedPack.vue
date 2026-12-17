<script setup>
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import { PACK_RARITY } from './packs.js';

// Sobre sin abrir destacado (v0.6/07, v0.6/25): bajo un foco, con la ciudad pixelada de fondo, NUEVO y contador.
// Es un botón: se toca y se abre (apertura de v0.6/05).
defineProps({
    pack: { type: Object, required: true }, // { id, type, name }
    count: { type: Number, default: 1 },
    disabled: { type: Boolean, default: false },
});
defineEmits(['open']);

// Ciudad pixelada: siluetas fijas, sin azar y sin movimiento.
const CITY = [14, 26, 18, 32, 22, 38, 16, 28, 20, 34, 12, 24];
</script>

<template>
    <div class="relative isolate overflow-hidden border-[3px] border-line bg-panel py-5" data-testid="featured-spotlight">
        <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 flex items-end justify-around opacity-40" aria-hidden="true" data-testid="featured-city" style="image-rendering: pixelated">
            <span v-for="(h, i) in CITY" :key="i" class="w-[7%] bg-panel-2" :style="{ height: `${h * 2}px` }" />
        </div>
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-full bg-[radial-gradient(ellipse_at_top,var(--neon)_0%,transparent_65%)] opacity-30" aria-hidden="true" data-testid="featured-light" />
        <p class="mb-2 text-center font-display text-[10px] text-text" data-testid="featured-count">Sobres sin abrir: {{ count }}</p>
        <button
            type="button"
            :disabled="disabled"
            :aria-label="`Abrir sobre ${pack.name}`"
            class="mx-auto block max-w-full disabled:opacity-60 motion-safe:transition-transform motion-safe:hover:-translate-y-1"
            data-testid="featured-pack"
            @click="$emit('open', pack)"
        >
            <PackSleeve :rarity="PACK_RARITY[pack.type]" is-new />
        </button>
    </div>
</template>
