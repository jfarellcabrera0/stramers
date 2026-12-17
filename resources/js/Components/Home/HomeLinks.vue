<script setup>
import { Link } from '@inertiajs/vue3';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Lista de secciones del menú (v0.6/07, v0.6/37): icono, nombre y, en Sobres, el contador de sin abrir.
// SOBRES es un botón: abre la vista de sobres sin abrir, que vive en la propia página.
defineProps({
    unopened: { type: Number, default: 0 },
    collectionHref: { type: String, required: true },
    decksHref: { type: String, required: true },
    settingsHref: { type: String, required: true },
});
defineEmits(['packs']);

const row = 'relative flex min-h-[56px] w-full items-center gap-3 border-[3px] border-line bg-panel-2 px-3 text-left font-display text-[10px] text-text shadow-pixel hover:border-text';
</script>

<template>
    <div class="grid grid-cols-1 gap-2" data-testid="home-links">
        <button type="button" :class="row" data-testid="link-packs" @click="$emit('packs')">
            <PixelIcon name="packs" :size="24" class="shrink-0" />
            <span class="flex-1">SOBRES</span>
            <span v-if="unopened > 0" class="border-[2px] border-neon bg-neon px-2 py-1 font-display text-[10px] text-ink" data-testid="unopened-count">{{ unopened }}</span>
        </button>
        <Link :href="collectionHref" :class="row" data-testid="link-collection"><PixelIcon name="collection" :size="24" class="shrink-0" />COLECCIÓN</Link>
        <Link :href="decksHref" :class="row" data-testid="link-decks"><PixelIcon name="decks" :size="24" class="shrink-0" />MAZOS</Link>
        <Link :href="settingsHref" :class="row" data-testid="link-settings"><PixelIcon name="settings" :size="24" class="shrink-0" />AJUSTES</Link>
    </div>
</template>
