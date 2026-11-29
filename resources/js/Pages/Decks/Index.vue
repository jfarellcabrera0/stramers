<script setup>
import GameLayout from '@/Layouts/GameLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

defineProps({
    decks: Array,
});
</script>

<template>
    <GameLayout title="Mis mazos">
        <Panel class="mb-4">
            <h1 class="font-display text-[12px]">Mis mazos</h1>
        </Panel>

        <div class="mb-4">
            <PixelButton :href="route('decks.create')" primary>Nuevo mazo</PixelButton>
        </div>

        <p v-if="decks.length === 0" class="mb-4 text-muted">Todavía no tienes ningún mazo.</p>

        <ul class="space-y-2" data-testid="decks">
            <li v-for="deck in decks" :key="deck.id" class="border-[3px] border-line bg-panel p-3 shadow-pixel">
                <p class="font-display text-[10px]" data-testid="deck-name">{{ deck.name }}</p>
                <p class="text-muted" data-testid="deck-count">{{ deck.cards_count }} cartas</p>
            </li>
        </ul>

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>
    </GameLayout>
</template>
