<script setup>
import { Link } from '@inertiajs/vue3';

// Accesos del menú nuevo (v0.6/07): SOBRES (con el contador de sobres sin abrir), COLECCIÓN, MAZOS y AJUSTES.
// SOBRES es un botón: abre la vista de sobres sin abrir, que vive en la propia página.
defineProps({
    unopened: { type: Number, default: 0 },
    collectionHref: { type: String, required: true },
    decksHref: { type: String, required: true },
    settingsHref: { type: String, required: true },
});
defineEmits(['packs']);

const tile = 'relative flex min-h-[56px] items-center justify-center border-[3px] border-line bg-panel-2 px-2 text-center font-display text-[10px] text-text shadow-pixel hover:border-text';
</script>

<template>
    <div class="grid grid-cols-2 gap-3" data-testid="home-links">
        <button type="button" :class="tile" data-testid="link-packs" @click="$emit('packs')">
            SOBRES
            <span v-if="unopened > 0" class="ml-2 border-[2px] border-neon bg-neon px-2 py-1 font-display text-[10px] text-ink" data-testid="unopened-count">{{ unopened }}</span>
        </button>
        <Link :href="collectionHref" :class="tile" data-testid="link-collection">COLECCIÓN</Link>
        <Link :href="decksHref" :class="tile" data-testid="link-decks">MAZOS</Link>
        <Link :href="settingsHref" :class="tile" data-testid="link-settings">AJUSTES</Link>
    </div>
</template>
