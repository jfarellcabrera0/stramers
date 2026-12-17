<script setup>
import { ref, watch } from 'vue';
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { UPCOMING_EXPANSIONS } from '@/data/expansions/index.js';
import { PACK_RARITY } from './packs.js';

// Pantalla SOBRES (v0.6/07): carrusel de los sobres sin abrir y ABRIR SOBRE a todo el ancho abajo.
const props = defineProps({
    packs: { type: Array, required: true },
    busy: { type: Boolean, default: false },
    upcoming: { type: Array, default: () => UPCOMING_EXPANSIONS }, // expansiones anunciadas (GAP-094)
});
const emit = defineEmits(['open', 'back']);

const selected = ref(0);
watch(() => props.packs.length, (n) => { if (selected.value >= n) selected.value = Math.max(0, n - 1); });
</script>

<template>
    <div data-testid="packs-view">
        <h2 class="font-display uppercase text-[12px]">Sobres</h2>
        <p v-if="!packs.length" class="mt-3 text-muted" data-testid="packs-empty">No tienes sobres sin abrir.</p>
        <template v-else>
            <!-- El carrusel se desliza dentro de su caja: la página no se desplaza en horizontal. -->
            <ul class="mt-3 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3" data-testid="packs-carousel">
                <li v-for="(pack, i) in packs" :key="pack.id" class="shrink-0 snap-center">
                    <button
                        type="button"
                        :aria-pressed="selected === i"
                        :aria-label="`Sobre ${pack.name}`"
                        :class="['block border-[3px] p-1', selected === i ? 'border-text' : 'border-transparent opacity-70']"
                        :data-testid="`carousel-pack-${pack.id}`"
                        @click="selected = i"
                    >
                        <PackSleeve :rarity="PACK_RARITY[pack.type]" />
                    </button>
                </li>
                <!-- Hueco «Próximamente»: sin acción, no se selecciona ni se abre. -->
                <li v-for="e in upcoming" :key="e.id" class="shrink-0 snap-center" :data-testid="`carousel-upcoming-${e.id}`">
                    <div class="block border-[3px] border-transparent p-1 opacity-70" aria-label="Próximamente">
                        <PackSleeve :expansion="e" />
                    </div>
                </li>
            </ul>
            <div class="mt-3">
                <PixelButton primary :disabled="busy" class="!min-h-[64px]" data-testid="open-pack" @click="emit('open', packs[selected])">ABRIR SOBRE</PixelButton>
            </div>
        </template>
        <div class="mt-3">
            <PixelButton data-testid="packs-back" @click="emit('back')">Volver al menú</PixelButton>
        </div>
    </div>
</template>
