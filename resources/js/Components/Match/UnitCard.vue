<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { sprite } from '@/Components/Card/sprite.js';
import { portraitPaths } from '@/Components/Card/portraits.js';
import { CATEGORY_LABEL, RARITY_LABEL } from '@/Components/Card/labels.js';

// Un creador o construcción en la mesa: nombre, estados y daño/vida actuales.
const props = defineProps({
    unit: { type: Object, required: true },
    card: { type: Object, required: true }, // la carta del motor, para el texto
    art: { type: String, default: null },
    entering: { type: Boolean, default: false },
    hit: { type: Boolean, default: false },
    ready: { type: Boolean, default: false },
    selected: { type: Boolean, default: false },
    target: { type: Boolean, default: false },
});

// Retrato de píxel propio del diseño v0.4/10 (GAP-086); sin él (carta nueva) se usa `art` o el sprite de siempre.
const paths = computed(() => (props.art ? [] : portraitPaths(props.unit.id)));
const src = computed(() => props.art ?? sprite(props.unit.id, props.unit.category));

const keywords = computed(() => {
    const u = props.unit;
    const out = [];
    if (u.building) out.push(['Construcción', '']);
    if (u.immune > 0) out.push(['Inmune', 'good']);
    if (u.evade) out.push([`Evasión ${u.evade}%`, '']);
    if (u.stun || u.stunned) out.push(['Aturdido', 'bad']);
    if (u.silenced) out.push(['Silenciado', 'bad']);
    if (u.id === 'grefg' && !u.silenced) out.push([`Récord ${u.grefg}/3`, 'good']);

    return out;
});

const title = computed(() => {
    const u = props.unit;
    const rest = u.silenced ? ' · Silenciado' : props.card.text ? ` · ${props.card.text}` : '';

    return `${u.name} · ${CATEGORY_LABEL[u.category]} · ${RARITY_LABEL[u.rarity]} · ${u.atk} daño, ${u.hp}/${u.maxHp} vida${rest}`;
});
</script>

<template>
    <div
        class="card"
        :class="[
            `cat-${unit.category}`,
            `rar-${unit.rarity}`,
            { asleep: unit.asleep && !unit.building, hit, enter: entering, ready, selected, target },
        ]"
        :data-unit="unit.uid"
        :data-key="unit.uid"
        :tabindex="ready || target ? 0 : undefined"
        :role="ready || target ? 'button' : undefined"
        :title="title"
    >
        <span class="rar" :class="unit.rarity"></span>
        <div class="art">
            <svg v-if="paths.length" class="portrait" viewBox="0 0 24 24" shape-rendering="crispEdges" aria-hidden="true" data-testid="portrait">
                <path v-for="p in paths" :key="p.fill" :fill="p.fill" :d="p.d" />
            </svg>
            <img v-else :src="src" alt="" draggable="false" />
        </div>
        <div class="body">
            <div class="name">{{ unit.name }}</div>
            <div class="kws">
                <span v-for="[text, kind] in keywords" :key="text" class="kw" :class="kind">{{ text }}</span>
            </div>
        </div>
        <div class="stats">
            <span class="stat atk" :class="{ buffed: unit.atk > unit.baseAtk }"><PixelIcon name="atk" :size="10" />{{ unit.atk }}</span>
            <span class="stat hp" :class="{ hurt: unit.hp < unit.maxHp, buffed: unit.maxHp > unit.baseHp }"><PixelIcon name="hp" :size="10" />{{ unit.hp }}</span>
        </div>
    </div>
</template>

<style scoped>
.card .art .portrait { width: 100%; height: 100%; max-height: 100%; image-rendering: pixelated; }
.card.cat-streamer .art { background: radial-gradient(circle at 50% 42%, var(--g-streamer-1) 0, var(--g-streamer-2) 38%, var(--g-streamer-3) 75%); }
.card.cat-youtuber .art { background: radial-gradient(circle at 50% 42%, var(--g-youtuber-1) 0, var(--g-youtuber-2) 38%, var(--g-youtuber-3) 75%); }
.card.cat-meme .art { background: radial-gradient(circle at 50% 42%, var(--g-meme-1) 0, var(--g-meme-2) 38%, var(--g-meme-3) 75%); }
.card.cat-construccion .art { background: radial-gradient(circle at 50% 42%, var(--g-construccion-1) 0, var(--g-construccion-2) 38%, var(--g-construccion-3) 75%); }
</style>
