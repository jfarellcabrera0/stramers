<script setup>
import { ref, watch, nextTick } from 'vue';
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { UPCOMING_EXPANSIONS, expansionOf } from '@/data/expansions/index.js';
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

// Carrusel (v0.6/52): deslizar cambia la expansión mostrada; los vecinos asoman y los puntos marcan la posición.
const track = ref(null);
const items = () => Array.from(track.value?.querySelectorAll('[data-pack-item]') ?? []);
function onScroll() {
    const el = track.value;
    if (!el) return;
    const mid = el.scrollLeft + el.clientWidth / 2;
    let best = 0;
    let dist = Infinity;
    items().forEach((li, i) => {
        const d = Math.abs(li.offsetLeft + li.offsetWidth / 2 - mid);
        if (d < dist) { dist = d; best = i; }
    });
    selected.value = best;
}
async function select(i) {
    selected.value = i;
    await nextTick();
    items()[i]?.scrollIntoView?.({ behavior: 'smooth', inline: 'center', block: 'nearest' });
}
</script>

<template>
    <div data-testid="packs-view">
        <h2 class="font-display uppercase text-[12px]">Sobres</h2>
        <p v-if="!packs.length" class="mt-3 text-muted" data-testid="packs-empty">No tienes sobres sin abrir.</p>
        <template v-else>
            <!-- El carrusel se desliza dentro de su caja: la página no se desplaza en horizontal. -->
            <ul ref="track" class="mt-3 flex snap-x snap-mandatory gap-4 overflow-x-auto px-[calc(50%-132px)] pb-3" data-testid="packs-carousel" @scroll.passive="onScroll">
                <li v-for="(pack, i) in packs" :key="pack.id" class="shrink-0 snap-center" data-pack-item>
                    <button
                        type="button"
                        :aria-pressed="selected === i"
                        :aria-label="`Sobre ${pack.name}`"
                        :class="['block border-[3px] p-1', selected === i ? 'border-text' : 'border-transparent opacity-70']"
                        :data-testid="`carousel-pack-${pack.id}`"
                        @click="select(i)"
                    >
                        <PackSleeve :expansion="expansionOf(pack.expansion)" :rarity="PACK_RARITY[pack.type]" :is-new="!!expansionOf(pack.expansion).nueva" />
                    </button>
                </li>
                <!-- Hueco «Próximamente»: sin acción, no se selecciona ni se abre. -->
                <li v-for="e in upcoming" :key="e.id" class="shrink-0 snap-center" data-upcoming-item :data-testid="`carousel-upcoming-${e.id}`">
                    <div class="block border-[3px] border-transparent p-1 opacity-70" aria-label="Próximamente">
                        <PackSleeve :expansion="e" />
                    </div>
                </li>
            </ul>
            <ol class="flex justify-center gap-2" aria-hidden="true" data-testid="packs-dots">
                <li v-for="(pack, i) in packs" :key="pack.id" :class="['h-2 w-2 border-2 border-text', selected === i ? 'bg-text' : 'bg-transparent']" :data-active="selected === i" />
            </ol>
            <div class="mt-3">
                <PixelButton primary :disabled="busy" class="!min-h-[64px]" data-testid="open-pack" @click="emit('open', packs[selected])">ABRIR SOBRE</PixelButton>
            </div>
        </template>
        <div class="mt-3">
            <PixelButton data-testid="packs-back" @click="emit('back')">Volver al menú</PixelButton>
        </div>
    </div>
</template>
