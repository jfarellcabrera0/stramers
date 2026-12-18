<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import SubTabs from '@/Components/Nav/SubTabs.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';

const DECK_SIZE = 20;

defineProps({
    decks: Array,
    selectedDeck: { type: Number, default: null },
});

// Borrar pide confirmación: primero se marca el mazo y después se confirma.
const confirming = ref(null);
const deleting = ref(false);

const destroy = (deck) => {
    deleting.value = true;
    router.delete(route('decks.destroy', deck.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <AppShell title="Colección">
        <SubTabs active="decks" />
        <Panel class="mb-4 flex items-center justify-between">
            <h1 class="font-display uppercase text-[12px]">Mis mazos</h1>
            <Chip data-testid="deck-total">{{ decks.length }} mazos</Chip>
        </Panel>

        <p v-if="decks.length === 0" class="mb-4 text-muted">Todavía no tienes ningún mazo.</p>

        <ul class="space-y-3" data-testid="decks">
            <li v-for="deck in decks" :key="deck.id" class="border-[3px] bg-panel p-3 shadow-pixel" :class="deck.id === selectedDeck ? 'border-ok' : 'border-line'" :data-deck="deck.id">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center border-[3px] border-line bg-panel-2 font-display text-[14px]" data-testid="deck-icon" aria-hidden="true">
                        {{ deck.name.charAt(0).toUpperCase() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center justify-between gap-2">
                            <span class="truncate font-display text-[10px]" data-testid="deck-name">{{ deck.name }}</span>
                            <Chip v-if="deck.id === selectedDeck" class="shrink-0 !text-ok" data-testid="selected">ACTIVO</Chip>
                        </p>
                        <p class="text-muted" data-testid="deck-count">{{ deck.cards_count }}/{{ DECK_SIZE }} cartas</p>
                        <div
                            class="mt-1 h-2 border-[2px] border-line bg-panel-2"
                            role="progressbar"
                            aria-label="Cartas del mazo"
                            :aria-valuenow="deck.cards_count"
                            aria-valuemin="0"
                            :aria-valuemax="DECK_SIZE"
                            data-testid="deck-progress"
                        >
                            <div class="h-full bg-action" :style="{ width: `${Math.min(100, (deck.cards_count / DECK_SIZE) * 100)}%` }" data-testid="deck-progress-bar"></div>
                        </div>
                    </div>
                </div>

                <div v-if="confirming === deck.id" class="mt-3" data-testid="confirm">
                    <p class="mb-2 text-live">¿Borrar «{{ deck.name }}»? No se puede deshacer.</p>
                    <div class="grid grid-cols-2 gap-3">
                        <PixelButton primary :disabled="deleting" data-testid="confirm-yes" @click="destroy(deck)">Sí, borrar</PixelButton>
                        <PixelButton data-testid="confirm-no" @click="confirming = null">Cancelar</PixelButton>
                    </div>
                </div>
                <div v-else class="mt-3 grid grid-cols-2 gap-3">
                    <PixelButton
                        v-if="deck.id !== selectedDeck"
                        :href="route('decks.select', deck.id)"
                        method="post"
                        primary
                        data-testid="select"
                    >
                        Seleccionar
                    </PixelButton>
                    <PixelButton :href="route('decks.edit', deck.id)">Editar</PixelButton>
                    <PixelButton data-testid="delete" @click="confirming = deck.id">Borrar</PixelButton>
                </div>
            </li>
        </ul>

        <Link
            :href="route('decks.create')"
            class="mt-3 flex min-h-[72px] items-center justify-center border-[3px] border-dashed border-line p-3 font-display text-[10px] text-muted"
            data-testid="new-deck"
        >
            + NUEVO MAZO
        </Link>
    </AppShell>
</template>
