<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Card from '@/Components/Card/Card.vue';
import CardSheet from '@/Components/Card/CardSheet.vue';

const props = defineProps({
    cards: Array,
    // Solo al editar: el mazo existente (id, nombre e ids de sus cartas).
    deck: { type: Object, default: null },
});

const DECK_SIZE = 20;

const editing = props.deck !== null;
const form = useForm({ name: props.deck?.name ?? '', cards: [...(props.deck?.cards ?? [])] });
const opened = ref(null);
// En el móvil el mazo empieza plegado para dejar sitio a la colección; el contador X/20 sigue visible.
const deckOpen = ref(!window.matchMedia('(max-width: 600px)').matches);

const selected = computed(() => props.cards.filter((card) => form.cards.includes(card.id)));
const complete = computed(() => form.cards.length === DECK_SIZE);

const toggle = (card) => {
    const i = form.cards.indexOf(card.id);
    if (i >= 0) form.cards.splice(i, 1);
    else if (form.cards.length < DECK_SIZE) form.cards.push(card.id);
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
        <form novalidate @submit.prevent="submit">
            <Panel class="mb-4">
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

            <details :open="deckOpen" class="mb-4 border-[3px] border-line bg-panel shadow-pixel-lg" data-testid="deck" @toggle="deckOpen = $event.target.open">
                <summary class="min-h-[44px] cursor-pointer p-3 font-display text-[10px]">
                    Tu mazo <Chip data-testid="counter">{{ form.cards.length }}/{{ DECK_SIZE }}</Chip>
                </summary>
                <ul class="space-y-1 p-3 pt-0">
                    <li v-if="selected.length === 0" class="text-muted">Toca cartas de tu colección para añadirlas.</li>
                    <li v-for="card in selected" :key="card.id" class="flex items-center justify-between gap-2">
                        <span>{{ card.cost }} · {{ card.name }}</span>
                        <button type="button" class="min-h-[44px] px-3 text-live" :aria-label="`Quitar ${card.name}`" @click="toggle(card)">
                            Quitar
                        </button>
                    </li>
                </ul>
            </details>

            <div class="mb-4 grid grid-cols-[repeat(auto-fill,minmax(136px,1fr))] items-start justify-items-center gap-3" data-testid="collection">
                <button
                    v-for="card in cards"
                    :key="card.id"
                    type="button"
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
                >
                    <Card :card="card" />
                </button>
            </div>

            <div class="grid gap-3">
                <button
                    type="submit"
                    :disabled="!complete || form.processing"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
                    data-testid="save"
                >
                    {{ complete ? 'Guardar' : `${form.cards.length}/${DECK_SIZE}` }}
                </button>
                <PixelButton :href="route('decks.index')">Cancelar</PixelButton>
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
