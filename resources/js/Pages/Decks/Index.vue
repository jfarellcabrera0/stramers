<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import SubTabs from '@/Components/Nav/SubTabs.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';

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
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Mis mazos</h1>
        </Panel>

        <div class="mb-4">
            <PixelButton :href="route('decks.create')" primary>Nuevo mazo</PixelButton>
        </div>

        <p v-if="decks.length === 0" class="mb-4 text-muted">Todavía no tienes ningún mazo.</p>

        <ul class="space-y-3" data-testid="decks">
            <li v-for="deck in decks" :key="deck.id" class="border-[3px] border-line bg-panel p-3 shadow-pixel" :data-deck="deck.id">
                <p class="font-display text-[10px]" data-testid="deck-name">{{ deck.name }}</p>
                <p v-if="deck.id === selectedDeck" class="mt-1">
                    <Chip class="!text-ok" data-testid="selected">Mazo seleccionado</Chip>
                </p>
                <p class="text-muted" data-testid="deck-count">{{ deck.cards_count }} cartas</p>
                <p v-if="deck.stage_warning" class="mt-1 text-live" data-testid="stage-warning">
                    Este mazo tiene escenarios y están apagados: se juegan como memes sin efecto.
                </p>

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

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>
    </AppShell>
</template>
