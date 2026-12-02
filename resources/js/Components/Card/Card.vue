<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { sprite } from './sprite.js';
import { CATEGORY_LABEL, RARITY_LABEL, hasStats } from './labels.js';

const props = defineProps({
    card: { type: Object, required: true },
    large: { type: Boolean, default: false },
});

const art = computed(() => props.card.image_url ?? sprite(props.card.slug, props.card.category));
const tag = computed(() => `${CATEGORY_LABEL[props.card.category]} · ${RARITY_LABEL[props.card.rarity]}`);
</script>

<template>
    <div class="pcard" :class="[`cat-${card.category}`, { large }]" :data-slug="card.slug">
        <div class="pcard-cost">{{ card.cost }}</div>
        <span class="pcard-rar" :class="`rar-${card.rarity}`" :title="RARITY_LABEL[card.rarity]"></span>
        <div class="pcard-art"><img :src="art" alt="" draggable="false" /></div>
        <div class="pcard-body">
            <div class="pcard-name">{{ card.name }}</div>
            <div class="pcard-tag">{{ tag }}</div>
            <div class="pcard-txt">{{ card.text }}</div>
            <div v-if="hasStats(card)" class="pcard-stats">
                <span class="pcard-stat atk" title="Daño"><PixelIcon name="damage" :size="12" />{{ card.atk }}</span>
                <span class="pcard-stat hp" title="Vida"><PixelIcon name="life" :size="12" />{{ card.hp }}</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.pcard {
    --c: var(--muted);
    position: relative;
    display: flex;
    flex-direction: column;
    width: 136px;
    min-height: 204px;
    overflow: hidden;
    background: var(--panel-2);
    border: 3px solid var(--c);
    box-shadow: 3px 3px 0 var(--shadow);
    user-select: none;
    -webkit-user-select: none;
}
.pcard.large {
    width: 160px;
    min-height: 240px;
}
.cat-streamer { --c: var(--c-streamer); }
.cat-youtuber { --c: var(--c-youtuber); }
.cat-meme { --c: var(--c-meme); }
.cat-construccion { --c: var(--c-lugar); }
.pcard-cost {
    position: absolute; top: 4px; left: 4px; z-index: 1;
    display: grid; place-items: center; width: 24px; height: 24px;
    background: var(--ink); border: 3px solid var(--coin); color: var(--coin);
    font-family: 'Press Start 2P', monospace; font-size: 9px; box-shadow: 2px 2px 0 var(--shadow);
}
.pcard-rar {
    position: absolute; top: 7px; right: 7px; z-index: 1; width: 10px; height: 10px;
    border: 2px solid var(--shadow); transform: rotate(45deg);
}
.rar-comun { background: #a397b0; }
.rar-rara { background: #4a90b8; }
.rar-epica { background: #b06ad8; }
.rar-legendaria { background: #f08a24; }
.pcard-art {
    display: grid; place-items: center; height: 62px;
    background: color-mix(in srgb, var(--c) 28%, var(--ink)); border-bottom: 3px solid var(--shadow);
}
.large .pcard-art { height: 72px; }
.pcard-art img { height: 48px; width: auto; image-rendering: pixelated; }
.large .pcard-art img { height: 56px; }
.pcard-body { display: flex; flex: 1; flex-direction: column; gap: 4px; padding: 6px 7px 7px; }
.pcard-name { font-size: 18px; line-height: 1.15; }
.large .pcard-name { font-size: 20px; }
.pcard-tag { color: var(--c); font-size: 14px; letter-spacing: 0.04em; text-transform: uppercase; }
.pcard-txt { color: var(--muted); font-size: 15px; line-height: 1.05; }
.large .pcard-txt { font-size: 17px; }
.pcard-stats { display: flex; justify-content: space-between; margin-top: auto; }
.pcard-stat {
    display: flex; align-items: center; justify-content: center; gap: 3px; min-width: 24px; height: 24px; padding: 0 4px;
    border: 2px solid var(--shadow); font-family: 'Press Start 2P', monospace; font-size: 9px;
}
.pcard-stat.atk { background: var(--c-meme); color: var(--ink); }
.pcard-stat.hp { background: var(--live); color: #fff; }
</style>
