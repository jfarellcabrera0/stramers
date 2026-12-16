<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { sprite } from '@/Components/Card/sprite.js';
import { portraitPaths } from '@/Components/Card/portraits.js';
import { CATEGORY_LABEL, RARITY_LABEL } from '@/Components/Card/labels.js';

// La carta completa de la partida (mano, inspector y hoja), con el aspecto del prototipo v0.10.
// `card` es una carta del motor (índice por slug); `art` es la URL de su imagen, si la tiene.
const props = defineProps({
    card: { type: Object, required: true },
    art: { type: String, default: null },
    // Estadísticas a mostrar si no son las base (creador en mesa con mejoras).
    atk: { type: Number, default: null },
    hp: { type: Number, default: null },
    text: { type: String, default: null },
});

// Retrato de píxel del diseño v0.4/10 (GAP-086, GAP-088); sin él (carta nueva) se usa `art` o el sprite de siempre.
const paths = computed(() => (props.art ? [] : portraitPaths(props.card.id)));
const src = computed(() => props.art ?? sprite(props.card.id, props.card.category));
const tag = computed(() => `${props.card.token ? 'Invocación' : CATEGORY_LABEL[props.card.category]} · ${RARITY_LABEL[props.card.rarity]}`);
</script>

<template>
    <div class="card" :class="[`cat-${card.category}`, `rar-${card.rarity}`]">
        <div class="cost">{{ card.token ? '–' : card.cost }}</div>
        <span class="rar" :class="card.rarity" :title="RARITY_LABEL[card.rarity]"></span>
        <div class="art">
            <svg v-if="paths.length" class="match-portrait" viewBox="0 0 24 24" shape-rendering="crispEdges" aria-hidden="true" data-testid="portrait">
                <path v-for="p in paths" :key="p.fill" :fill="p.fill" :d="p.d" />
            </svg>
            <img v-else :src="src" alt="" draggable="false" />
        </div>
        <div class="body">
            <div class="name">{{ card.name }}</div>
            <div class="tag">{{ tag }}</div>
            <div class="txt">{{ text ?? card.text }}</div>
            <div v-if="card.isUnit" class="stats">
                <span class="stat atk"><PixelIcon name="atk" :size="12" />{{ atk ?? card.atk }}</span>
                <span class="stat hp"><PixelIcon name="hp" :size="12" />{{ hp ?? card.hp }}</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.card .art .match-portrait { height: 100%; max-height: 100%; aspect-ratio: 1; image-rendering: pixelated; }
</style>
