<script setup>
import { Link } from '@inertiajs/vue3';
import { sound } from '@/Game/ui/sound.js';

// Pestañas internas de «Colección» (CAP20-F02-AC02). La activa la declara cada página.
defineProps({
    active: { type: String, required: true },
});

const SUBTABS = [
    { key: 'cards', label: 'Cartas', route: 'collection.index' },
    { key: 'catalog', label: 'Catálogo', route: 'catalog.index' },
    { key: 'decks', label: 'Mazos', route: 'decks.index' },
];
</script>

<template>
    <nav class="mb-4 grid grid-cols-3 gap-2" aria-label="Colección">
        <Link
            v-for="tab in SUBTABS"
            :key="tab.key"
            :href="route(tab.route)"
            :aria-current="active === tab.key ? 'page' : undefined"
            :data-testid="`subtab-${tab.key}`"
            @click="sound.play('clic')"
            :class="[
                'flex min-h-[44px] items-center justify-center border-[3px] px-1 text-center text-[18px] leading-none',
                active === tab.key ? 'border-live bg-panel-2 text-text' : 'border-line bg-panel text-muted',
            ]"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
