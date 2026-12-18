<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import SubTabs from '@/Components/Nav/SubTabs.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Card from '@/Components/Card/Card.vue';
import CardDetail from '@/Components/Card/CardDetail.vue';
import { EXPANSIONS, isUpcoming } from '@/data/expansions/index.js';
import { RARITY_LABEL } from '@/Components/Card/labels.js';
import { filterCards, progressByExpansion } from '@/Components/Card/collection.js';

const props = defineProps({
    cards: Array,
    owned: Number,
    total: Number,
    deck: { type: Object, default: null },
});

const page = usePage();
const expansion = ref('');
const rarity = ref('');
const cost = ref('');
const query = ref('');
const selected = ref(null);

const expansions = EXPANSIONS.filter((e) => !isUpcoming(e));
const rarities = Object.entries(RARITY_LABEL);
const costs = [0, 1, 2, 3, 4, 5, 6, 7];
const progress = computed(() => progressByExpansion(props.cards));
const shown = computed(() => filterCards(props.cards, { expansion: expansion.value, rarity: rarity.value, cost: cost.value === '' ? '' : Number(cost.value), query: query.value }));
const error = computed(() => page.props.errors?.deck ?? null);

const add = (card) => router.post(route('collection.add-to-deck', card.slug), {}, { preserveScroll: true });

const field = 'min-h-[44px] border-[3px] border-line bg-panel-2 px-2 text-[19px] text-text';
</script>

<template>
    <AppShell title="Colección">
        <SubTabs active="cards" />
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Colección</h1>
            <p class="mt-2">
                <Chip data-testid="counter">{{ owned }}/{{ total }}</Chip>
            </p>
            <ul class="mt-3 grid gap-2" data-testid="progress">
                <li v-for="e in progress" :key="e.id" :data-expansion="e.id">
                    <p class="flex justify-between text-[19px]"><span>{{ e.nombre }}</span><span data-testid="expansion-count">{{ e.owned }}/{{ e.total }}</span></p>
                    <div
                        class="h-3 border-2 border-line bg-ink"
                        role="progressbar"
                        :aria-valuenow="e.owned"
                        aria-valuemin="0"
                        :aria-valuemax="e.total"
                        :aria-label="`Progreso de ${e.nombre}`"
                    >
                        <div class="h-full bg-action" :style="{ width: e.total ? `${(e.owned / e.total) * 100}%` : '0%' }"></div>
                    </div>
                </li>
            </ul>
        </Panel>

        <form class="mb-4 flex flex-wrap gap-2" role="search" data-testid="filters" @submit.prevent>
            <input v-model="query" type="search" placeholder="Buscar" aria-label="Buscar carta" data-testid="search" :class="field" />
            <select v-model="expansion" aria-label="Expansión" data-testid="filter-expansion" :class="field">
                <option value="">Todas las expansiones</option>
                <option v-for="e in expansions" :key="e.id" :value="e.id">{{ e.nombre }}</option>
            </select>
            <select v-model="rarity" aria-label="Rareza" data-testid="filter-rarity" :class="field">
                <option value="">Toda rareza</option>
                <option v-for="[id, label] in rarities" :key="id" :value="id">{{ label }}</option>
            </select>
            <select v-model="cost" aria-label="Coste" data-testid="filter-cost" :class="field">
                <option value="">Todo coste</option>
                <option v-for="c in costs" :key="c" :value="c">{{ c === 7 ? '7 o más' : c }}</option>
            </select>
        </form>

        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-4">
            <div class="grid grid-cols-3 items-stretch gap-3 lg:grid-cols-5" data-testid="grid">
                <button
                    v-for="card in shown"
                    :key="card.slug"
                    type="button"
                    class="relative flex min-w-0 flex-col text-left"
                    :data-owned="card.owned"
                    :aria-label="card.owned ? card.name : `${card.name} (no la tienes)`"
                    @click="selected = card"
                >
                    <Card :card="card" :locked="!card.owned" fluid class="flex-1" />
                    <span v-if="card.copies > 1" class="absolute right-1 top-1 z-10 border-2 border-line bg-panel-2 px-1 text-[18px] text-text" data-testid="copies">×{{ card.copies }}</span>
                </button>
                <p v-if="!shown.length" class="col-span-3 text-[19px] lg:col-span-5 text-muted">Ninguna carta coincide.</p>
            </div>
            <CardDetail class="lg:sticky lg:top-4" :card="selected" :deck="deck" :error="error" @add="add" @close="selected = null" />
        </div>
    </AppShell>
</template>
