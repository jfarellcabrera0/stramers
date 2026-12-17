<script setup>
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { CATEGORY_LABEL, RARITY_LABEL } from '@/Components/Card/labels.js';

defineProps({
    cards: Array,
});
</script>

<template>
    <AppShell :back="route('more')" title="Administrar cartas">
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Administrar cartas</h1>
            <p class="mt-2 text-muted">{{ cards.length }} cartas</p>
        </Panel>

        <div class="mb-4">
            <PixelButton :href="route('admin.cards.create')" primary>Nueva carta</PixelButton>
        </div>

        <ul class="space-y-2">
            <li v-for="card in cards" :key="card.id" class="border-[3px] border-line bg-panel p-2 shadow-pixel">
                <p class="font-display text-[10px]">{{ card.name }}</p>
                <p class="text-muted">
                    {{ CATEGORY_LABEL[card.category] }} · {{ RARITY_LABEL[card.rarity] }} · coste {{ card.cost }}
                    <span v-if="card.is_token"> · invocación</span>
                    <span v-else-if="!card.obtainable"> · no obtenible</span>
                </p>
                <div class="mt-2">
                    <PixelButton :href="route('admin.cards.edit', card.id)">Editar</PixelButton>
                </div>
            </li>
        </ul>

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>
    </AppShell>
</template>
