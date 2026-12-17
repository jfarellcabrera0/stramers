<script setup>
import { computed } from 'vue';
import { sprite } from '@/Components/Card/sprite.js';

// Ficha del escenario compartido (CAP19-F03-AC01): entre las dos mesas, con el color de su dueño y «tuyo» o «del rival».
// `stage` es `{ slug, owner }` o null; `card` es la carta del motor; `me` es el canal de quien mira.
const props = defineProps({
    stage: { type: Object, default: null },
    card: { type: Object, default: null },
    art: { type: String, default: null },
    me: { type: Number, required: true },
});
defineEmits(['open']);

const mine = computed(() => props.stage?.owner === props.me);
const src = computed(() => props.art ?? (props.card ? sprite(props.card.id, props.card.category) : null));
</script>

<template>
    <button
        v-if="stage && card" type="button" class="stage-tile" :class="mine ? 'is-mine' : 'is-rival'" data-testid="stage" data-key="stage"
        :aria-label="`Escenario: ${card.name}, ${mine ? 'tuyo' : 'del rival'}`" @click.stop="$emit('open')"
    >
        <img :src="src" alt="" draggable="false" />
        <span class="stage-name">{{ card.name }}</span>
        <span class="stage-owner" data-testid="stage-owner">{{ mine ? 'tuyo' : 'del rival' }}</span>
    </button>
    <div v-else class="stage-tile is-empty" data-testid="stage-empty">Sin escenario</div>
</template>

<style scoped>
.stage-tile {
    display: flex; align-items: center; gap: 8px; min-width: 0; max-width: 100%; box-sizing: border-box;
    padding: 4px 8px; border: 2px solid var(--line, #2f3552); border-radius: 6px;
    background: var(--panel-2, #21263d); color: var(--text, #eef0fa); font: inherit; cursor: pointer;
}
.stage-tile img { width: 32px; height: 32px; image-rendering: pixelated; flex: none; }
.stage-tile.is-mine { border-color: var(--coin, #36d6c3); }
.stage-tile.is-rival { border-color: var(--live, #ff3b5c); }
.stage-tile.is-empty { cursor: default; color: var(--muted, #9aa1c2); font-size: 13px; border-style: dashed; }
.stage-name { font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.stage-owner { font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; }
</style>
