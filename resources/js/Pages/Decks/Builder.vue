<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Card from '@/Components/Card/Card.vue';
import CardSheet from '@/Components/Card/CardSheet.vue';
import DeckCurve from '@/Components/Decks/DeckCurve.vue';
import DeckRow from '@/Components/Decks/DeckRow.vue';
import { bucket } from '@/Components/Decks/curve.js';

const props = defineProps({
    cards: Array,
    // Solo al editar: el mazo existente (id, nombre e ids de sus cartas).
    deck: { type: Object, default: null },
});

const DECK_SIZE = 20;

const editing = props.deck !== null;
const form = useForm({ name: props.deck?.name ?? '', cards: [...(props.deck?.cards ?? [])] });
const opened = ref(null);
// En el móvil la colección se abre con AÑADIR CARTAS; en escritorio está siempre a la vista.
const adding = ref(false);

// Copias de una carta en el mazo y máximo que admite: lo que tiene, con tope por rareza (GAP-095).
const count = (card) => form.cards.filter((id) => id === card.id).length;
const limit = (card) => Math.min(card.copies ?? 1, card.max_copies ?? 1);
const selected = computed(() => props.cards.filter((card) => form.cards.includes(card.id)).flatMap((card) => Array(count(card)).fill(card)));
const costFilter = ref(null);
const shown = computed(() => (costFilter.value === null ? selected.value : selected.value.filter((c) => bucket(c.cost) === costFilter.value)));
const complete = computed(() => form.cards.length === DECK_SIZE);

// Tocar añade una copia mientras queden; con todas las copias puestas, tocar las quita (quitar una desde el mazo).
const add = (card) => {
    if (form.cards.length < DECK_SIZE && count(card) < limit(card)) form.cards.push(card.id);
};
const remove = (card) => {
    const i = form.cards.lastIndexOf(card.id);
    if (i >= 0) form.cards.splice(i, 1);
};
const toggle = (card) => (count(card) >= limit(card) ? remove(card) : add(card));

// En escritorio se arrastra una carta de la colección al mazo.
const drop = (e) => {
    const card = props.cards.find((c) => String(c.id) === e.dataTransfer?.getData('text/plain'));
    if (card) add(card);
};

// En pantallas de 600 px o menos, una pulsación larga abre la carta en grande.
let pressTimer = null;
const pressStart = (card) => {
    if (!window.matchMedia('(max-width: 600px)').matches) return;
    pressTimer = setTimeout(() => (opened.value = card), 500);
};
const pressEnd = () => clearTimeout(pressTimer);

const submit = () => {
    if (!complete.value) return;
    if (editing) form.put(route('decks.update', props.deck.id));
    else form.post(route('decks.store'));
};
</script>

<template>
    <AppShell :back="route('decks.index')" :title="editing ? 'Editar mazo' : 'Nuevo mazo'">
        <form novalidate class="lg:grid lg:grid-cols-[1fr_380px] lg:items-start lg:gap-4" @submit.prevent="submit">
            <Panel class="mb-4 lg:col-start-2 lg:row-start-1">
                <h1 class="font-display uppercase text-[12px]">{{ editing ? 'Editar mazo' : 'Nuevo mazo' }}</h1>
                <label class="mt-3 block text-muted">
                    Nombre
                    <input
                        v-model="form.name"
                        type="text"
                        maxlength="30"
                        class="min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text"
                        data-testid="deck-name"
                    />
                    <span v-if="form.errors.name" class="block text-live" data-error="name">{{ form.errors.name }}</span>
                </label>
                <span v-if="form.errors.cards" class="mt-2 block text-live" data-error="cards">{{ form.errors.cards }}</span>
            </Panel>

            <section class="mb-4 lg:col-start-2 lg:row-start-2 border-[3px] border-line bg-panel p-3 shadow-pixel-lg" data-testid="deck" @dragover.prevent @drop.prevent="drop">
                <h2 class="mb-2 font-display text-[10px]">
                    Tu mazo <Chip data-testid="counter">{{ form.cards.length }}/{{ DECK_SIZE }}</Chip>
                </h2>
                <DeckCurve :cards="selected" :active="costFilter" @pick="costFilter = $event" />
                <ul class="mt-3 max-h-[34vh] space-y-1 overflow-y-auto" data-testid="deck-list">
                    <li v-if="selected.length === 0" class="text-muted">Toca cartas de tu colección para añadirlas.</li>
                    <DeckRow v-for="(card, i) in shown" :key="`${card.id}-${i}`" :card="card" @remove="remove" />
                </ul>
                <p class="mt-2 text-center text-[18px] text-muted">Desliza una carta a la izquierda para quitarla</p>
            </section>

            <div class="mb-4 grid-cols-[repeat(auto-fill,minmax(136px,1fr))] lg:grid lg:col-start-1 lg:row-span-3 lg:row-start-1 lg:mb-0 items-start justify-items-center gap-3" :class="adding ? 'grid' : 'hidden'" data-testid="collection">
                <button
                    v-for="card in cards"
                    :key="card.id"
                    type="button"
                    draggable="true"
                    class="text-left"
                    :class="{ chosen: form.cards.includes(card.id) }"
                    :data-chosen="form.cards.includes(card.id)"
                    :aria-pressed="form.cards.includes(card.id)"
                    :aria-label="card.name"
                    @click="toggle(card)"
                    @pointerdown="pressStart(card)"
                    @pointerup="pressEnd"
                    @pointerleave="pressEnd"
                    @contextmenu.prevent
                    @dragstart="$event.dataTransfer?.setData('text/plain', String(card.id))"
                >
                    <Card :card="card" />
                    <span v-if="limit(card) > 1" class="block text-center text-muted" data-testid="copies">{{ count(card) }}/{{ limit(card) }}</span>
                </button>
            </div>

            <div class="grid gap-3 lg:col-start-2 lg:row-start-3">
                <button
                    type="button"
                    class="flex min-h-[52px] w-full flex-col items-center justify-center border-[3px] border-action bg-action px-3 py-2 font-display text-[10px] text-ink shadow-pixel lg:hidden"
                    :aria-expanded="adding"
                    data-testid="add-cards"
                    @click="adding = !adding"
                >
                    <span>+ AÑADIR CARTAS</span>
                    <span class="mt-1 font-body text-[18px] normal-case">{{ complete ? 'Mazo completo' : `Faltan ${DECK_SIZE - form.cards.length} para completar` }}</span>
                </button>
                <button
                    type="submit"
                    :disabled="!complete || form.processing"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-dashed border-action px-3 py-2 font-display text-[10px] text-action disabled:opacity-50"
                    :class="{ '!border-solid !bg-live !text-white': complete }"
                    data-testid="save"
                >
                    GUARDAR MAZO
                </button>
            </div>
        </form>

        <CardSheet v-if="opened" :card="opened" @close="opened = null" />
    </AppShell>
</template>

<style scoped>
/* Carta elegida para el mazo. */
.chosen {
    outline: 3px solid var(--ok);
    outline-offset: 1px;
}
</style>
