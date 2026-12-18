<script>
import { EXPANSIONS } from '@/data/expansions/index.js';

const FRAME_COLORS = { 'marco-dorado': '#f5c542', 'marco-neon': '#39ffb6', 'marco-veterano': '#b8b8c8' };

/** Expansión de la que toma colores y emblema un cosmético, por su slug (v0.6/51). */
export function expansionFor(slug) {
    const by = (id) => EXPANSIONS.find((e) => e.id === id);
    if (/glitch/.test(slug)) return by('glitch');
    if (/nocturn|estrella/.test(slug)) return by('maraton');
    if (/llama/.test(slug)) return by('subs');
    return by('directo') ?? EXPANSIONS[0];
}

export function frameColor(slug) {
    return FRAME_COLORS[slug] ?? '#f5c542';
}
</script>

<script setup>
import { computed } from 'vue';

// Vista previa de un cosmético (v0.6/51): reverso de carta, marco o avatar dibujados con los colores de su expansión.
const props = defineProps({
    item: { type: Object, required: true },
    size: { type: Number, default: 96 },
});

const exp = computed(() => expansionFor(props.item.slug));
const bg = computed(() => `linear-gradient(160deg, ${exp.value.colores[1]}, ${exp.value.colores[0]} 70%)`);
</script>

<template>
    <div class="mx-auto flex items-center justify-center" :style="{ height: `${size}px` }" :data-kind="item.kind" data-testid="preview" aria-hidden="true">
        <div
            v-if="item.kind === 'card_back'"
            class="flex items-center justify-center border-[3px] shadow-pixel"
            :style="{ width: `${Math.round(size * 0.7)}px`, height: `${size}px`, background: bg, borderColor: exp.acento }"
        >
            <svg :width="size * 0.4" :height="size * 0.4" viewBox="0 0 24 24" :fill="exp.acento" shape-rendering="crispEdges"><path :d="exp.emblema" /></svg>
        </div>
        <div
            v-else-if="item.kind === 'frame'"
            class="flex items-center justify-center bg-panel-2"
            :style="{ width: `${size}px`, height: `${size}px`, border: `${Math.max(4, Math.round(size / 14))}px solid ${frameColor(item.slug)}`, boxShadow: `0 0 0 3px #0d0a1f` }"
        >
            <span class="font-display text-[10px] text-muted">TÚ</span>
        </div>
        <div
            v-else
            class="flex items-center justify-center"
            :style="{ width: `${size}px`, height: `${size}px`, background: bg, clipPath: 'polygon(30% 0,70% 0,100% 30%,100% 70%,70% 100%,30% 100%,0 70%,0 30%)' }"
        >
            <svg :width="size * 0.5" :height="size * 0.5" viewBox="0 0 24 24" :fill="exp.acento" shape-rendering="crispEdges"><path :d="exp.emblema" /></svg>
        </div>
    </div>
</template>
