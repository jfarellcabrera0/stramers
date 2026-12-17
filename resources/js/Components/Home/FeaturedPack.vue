<script setup>
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import { PACK_RARITY } from './packs.js';

// Sobre sin abrir destacado (v0.6/07): es un botón, se toca y se abre (apertura de v0.6/05).
defineProps({
    pack: { type: Object, required: true }, // { id, type, name }
    disabled: { type: Boolean, default: false },
});
defineEmits(['open']);
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        :aria-label="`Abrir sobre ${pack.name}`"
        class="mx-auto block disabled:opacity-60 motion-safe:transition-transform motion-safe:hover:-translate-y-1"
        data-testid="featured-pack"
        @click="$emit('open', pack)"
    >
        <PackSleeve :rarity="PACK_RARITY[pack.type]" />
    </button>
</template>
