<script setup>
import { computed, ref } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import SubTabs from '@/Components/Nav/SubTabs.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Card from '@/Components/Card/Card.vue';
import CardSheet from '@/Components/Card/CardSheet.vue';
import { CATEGORY_LABEL, RARITY_LABEL, filterCards } from '@/Components/Card/labels.js';

const props = defineProps({
    cards: Array,
});

const category = ref('');
const rarity = ref('');
const opened = ref(null);

const visible = computed(() =>
    filterCards(props.cards, { category: category.value || null, rarity: rarity.value || null }),
);

// En pantallas de 600 px o menos la carta se abre en grande (CAP02-F02-AC05).
const open = (card) => {
    if (window.matchMedia('(max-width: 600px)').matches) opened.value = card;
};

const selectClass =
    'min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell title="Colección">
        <SubTabs active="catalog" />
        <Panel class="mb-4">
            <h1 class="mb-3 font-display uppercase text-[12px]">Catálogo</h1>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-muted">
                    Categoría
                    <select v-model="category" :class="selectClass" data-testid="filter-category">
                        <option value="">Todas</option>
                        <option v-for="(label, key) in CATEGORY_LABEL" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
                <label class="block text-muted">
                    Rareza
                    <select v-model="rarity" :class="selectClass" data-testid="filter-rarity">
                        <option value="">Todas</option>
                        <option v-for="(label, key) in RARITY_LABEL" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
            </div>
            <p class="mt-3 text-muted" data-testid="count">{{ visible.length }} de {{ cards.length }} cartas</p>
        </Panel>

        <div class="grid grid-cols-[repeat(auto-fill,minmax(136px,1fr))] items-start justify-items-center gap-3" data-testid="grid">
            <button
                v-for="card in visible"
                :key="card.slug"
                type="button"
                class="text-left"
                :aria-label="card.name"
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
