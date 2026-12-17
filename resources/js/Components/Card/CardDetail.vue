<script setup>
import Card from './Card.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { EXPANSIONS } from '@/data/expansions/index.js';
import { RARITY_LABEL } from './labels.js';
import { expansionOf } from './collection.js';

// Ficha de carta (GAP-095): carta grande, expansión, texto y AÑADIR AL MAZO. En escritorio es el panel de la derecha;
// en el móvil una hoja inferior con el botón al alcance del pulgar.
const props = defineProps({
    card: { type: Object, default: null },
    deck: { type: Object, default: null },
    error: { type: String, default: null },
});
const emit = defineEmits(['add', 'close']);

const expansionName = () => EXPANSIONS.find((e) => e.id === expansionOf(props.card))?.nombre ?? '';
const inDeck = () => !!props.deck?.slugs.includes(props.card.slug);
</script>

<template>
    <aside
        class="fixed inset-x-0 bottom-0 z-30 border-t-[3px] border-line bg-panel p-3 shadow-pixel-lg lg:static lg:z-auto lg:block lg:border-[3px]"
        :class="card ? 'block' : 'hidden'"
        aria-label="Ficha de carta"
        data-testid="detail"
    >
        <template v-if="card">
            <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-3">
                <Card :card="card" :locked="!card.owned" large />
                <div class="min-w-0 text-[19px] leading-tight text-muted">
                    <template v-if="card.owned">
                        <p class="font-display text-[11px] text-text">{{ card.name }}</p>
                        <p class="mt-1" data-testid="detail-meta">{{ expansionName() }} · {{ RARITY_LABEL[card.rarity] ?? card.rarity }}</p>
                        <p class="mt-2 text-text">{{ card.text || 'Sin efecto.' }}</p>
                    </template>
                    <p v-else class="text-text" data-testid="detail-locked">Aún no tienes esta carta.</p>
                </div>
            </div>
            <p v-if="error" class="mt-2 text-[19px] text-red-400" role="alert" data-testid="detail-error">{{ error }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <PixelButton
                    data-testid="add-to-deck" primary
                    :disabled="!card.owned || !deck || inDeck()"
                    @click="emit('add', card)"
                >AÑADIR AL MAZO</PixelButton>
                <PixelButton class="lg:hidden" @click="emit('close')">Cerrar</PixelButton>
            </div>
            <p v-if="!deck" class="mt-1 text-[19px] text-muted">No tienes un mazo seleccionado.</p>
            <p v-else-if="card.owned && inDeck()" class="mt-1 text-[19px] text-muted">Ya está en «{{ deck.name }}».</p>
        </template>
        <p v-else class="text-[19px] text-muted">Elige una carta para ver su ficha.</p>
    </aside>
</template>
