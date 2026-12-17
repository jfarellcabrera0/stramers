<script setup>
import { ref } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import SubTabs from '@/Components/Nav/SubTabs.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Card from '@/Components/Card/Card.vue';
import CardSheet from '@/Components/Card/CardSheet.vue';

defineProps({
    cards: Array,
    owned: Number,
    total: Number,
});

const opened = ref(null);

// En pantallas de 600 px o menos la carta se abre en grande.
const open = (card) => {
    if (window.matchMedia('(max-width: 600px)').matches) opened.value = card;
};
</script>

<template>
    <AppShell title="Colección">
        <SubTabs active="cards" />
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Colección</h1>
            <p class="mt-2">
                <Chip data-testid="counter">{{ owned }} de {{ total }}</Chip>
            </p>
        </Panel>

        <div class="grid grid-cols-[repeat(auto-fill,minmax(136px,1fr))] items-start justify-items-center gap-3" data-testid="grid">
            <button
                v-for="card in cards"
                :key="card.slug"
                type="button"
                class="text-left"
                :class="{ 'not-owned': !card.owned }"
                :data-owned="card.owned"
                :aria-label="card.owned ? card.name : `${card.name} (no la tienes)`"
                @click="open(card)"
            >
                <Card :card="card" />
            </button>
        </div>

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>

        <CardSheet v-if="opened" :card="opened" @close="opened = null" />
    </AppShell>
</template>

<style scoped>
/* Cartas que el jugador no posee: atenuadas, como .unplayable del prototipo. */
.not-owned {
    filter: grayscale(0.7) brightness(0.7);
}
</style>
