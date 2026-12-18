<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { sprite } from './sprite.js';
import { portraitPaths } from './portraits.js';
import { RARITY_LABEL, hasRivets, hasStats, highlightText } from './labels.js';

// La carta del rediseño v0.4/10 (GAP-086): retrato por carta, marco por rareza y solo lo esencial.
const props = defineProps({
    card: { type: Object, required: true },
    large: { type: Boolean, default: false },
    // Ocupa el ancho y el alto de su celda (rejilla de la colección, v0.6/39).
    fluid: { type: Boolean, default: false },
    // Carta que no se tiene: silueta oscura con «?» (v0.6/26, GAP-095). Sin nombre ni texto.
    locked: { type: Boolean, default: false },
});

// Precedencia (CAP02-F02-AC04, GAP-086): `image_url`, luego el retrato propio y, si no hay ninguno, el sprite de siempre.
const paths = computed(() => (props.card.image_url ? [] : portraitPaths(props.card.slug)));
const fallback = computed(() => props.card.image_url ?? sprite(props.card.slug, props.card.category));
const parts = computed(() => highlightText(props.card.text));
</script>

<template>
    <div
        v-if="locked"
        class="pcard locked"
        :class="{ large, fluid }"
        :data-slug="card.slug"
    >
        <div class="pcard-art"><span class="pcard-mark" data-testid="silhouette">?</span></div>
    </div>
    <div
        v-else
        class="pcard"
        :class="[`cat-${card.category}`, `rar-${card.rarity}`, { large, fluid, locked, token: card.is_token }]"
        :data-slug="card.slug"
    >
        <div class="pcard-art">
            <span class="pcard-ground"></span>
            <svg v-if="paths.length" class="pcard-portrait" viewBox="0 0 24 24" shape-rendering="crispEdges" aria-hidden="true" data-testid="portrait">
                <path v-for="p in paths" :key="p.fill" :fill="p.fill" :d="p.d" />
            </svg>
            <img v-else class="pcard-img" :src="fallback" alt="" draggable="false" />
            <div class="pcard-cost">{{ card.cost }}</div>
            <span v-if="card.is_token" class="pcard-seal">INVOCACIÓN</span>
        </div>
        <div class="pcard-head">
            <div class="pcard-name">{{ card.name }}</div>
            <span class="pcard-rar" :title="RARITY_LABEL[card.rarity]"></span>
        </div>
        <div class="pcard-body">
            <div class="pcard-txt"><template v-for="(p, i) in parts" :key="i"><b v-if="p.keyword" class="pcard-kw">{{ p.text }}</b><template v-else>{{ p.text }}</template></template></div>
            <div v-if="hasStats(card)" class="pcard-stats">
                <span class="pcard-stat atk" title="Daño"><PixelIcon name="atk" :size="12" />{{ card.atk }}</span>
                <span class="pcard-stat hp" title="Vida"><PixelIcon name="hp" :size="12" />{{ card.hp }}</span>
            </div>
        </div>
        <template v-if="hasRivets(card)">
            <span class="pcard-rivet tl"></span><span class="pcard-rivet tr"></span>
            <span class="pcard-rivet bl"></span><span class="pcard-rivet br"></span>
        </template>
    </div>
</template>

<style scoped>
/* Silueta (v0.6/39): mismo tamaño y forma que una carta, sin color de rareza. */
.pcard.locked { --r: var(--card-ink); background: var(--card-silhouette); }
.pcard.locked .pcard-art { flex: 1; align-items: center; height: auto; background: var(--card-silhouette); border-bottom: 0; }
.pcard.fluid { width: 100%; height: 100%; }
.pcard-mark { color: var(--card-silhouette-mark); font-family: 'Press Start 2P', monospace; font-size: 32px; }
.pcard {
    --r: var(--r-comun);
    --g1: var(--g-streamer-1); --g2: var(--g-streamer-2); --g3: var(--g-streamer-3);
    position: relative;
    display: flex;
    flex-direction: column;
    width: 136px;
    min-height: 224px;
    box-sizing: border-box;
    background: var(--card-bg);
    border: 3px solid var(--r);
    box-shadow: 4px 4px 0 var(--card-shadow);
    color: var(--card-text);
    user-select: none;
    -webkit-user-select: none;
}
.pcard.large { width: 160px; min-height: 262px; }

/* Foco radial del color de la categoría */
.cat-streamer { --g1: var(--g-streamer-1); --g2: var(--g-streamer-2); --g3: var(--g-streamer-3); }
.cat-youtuber { --g1: var(--g-youtuber-1); --g2: var(--g-youtuber-2); --g3: var(--g-youtuber-3); }
.cat-meme { --g1: var(--g-meme-1); --g2: var(--g-meme-2); --g3: var(--g-meme-3); }
.cat-lugar { --g1: var(--g-lugar-1); --g2: var(--g-lugar-2); --g3: var(--g-lugar-3); }

/* Marco por rareza: común y rara, borde liso; épica, doble filo y remaches; legendaria, filo dorado, remaches y brillo */
.rar-comun { --r: var(--r-comun); }
.rar-rara { --r: var(--r-rara); }
.rar-epica {
    --r: var(--r-epica);
    box-shadow: inset 0 0 0 2px var(--card-ink), inset 0 0 0 4px var(--r-epica-edge), 4px 4px 0 var(--card-shadow);
}
.rar-legendaria {
    --r: var(--r-legendaria);
    box-shadow: inset 0 0 0 2px var(--card-ink), inset 0 0 0 4px var(--r-legendaria-edge), 4px 4px 0 var(--card-shadow), 0 0 0 2px var(--card-ink), 0 0 14px var(--r-legendaria);
}
.pcard.token { border-style: dashed; }

.pcard-rivet { position: absolute; z-index: 2; width: 5px; height: 5px; background: var(--card-ink); border: 1px solid var(--r); }
.rar-epica .pcard-rivet { border-color: var(--r-epica-edge); }
.rar-legendaria .pcard-rivet { border-color: var(--r-legendaria-edge); }
.pcard-rivet.tl { top: 1px; left: 1px; }
.pcard-rivet.tr { top: 1px; right: 1px; }
.pcard-rivet.bl { bottom: 1px; left: 1px; }
.pcard-rivet.br { bottom: 1px; right: 1px; }

.pcard-art {
    position: relative; display: flex; align-items: flex-end; justify-content: center; height: 104px; overflow: hidden;
    background: radial-gradient(circle at 50% 42%, var(--g1) 0, var(--g2) 38%, var(--g3) 75%);
    border-bottom: 3px solid var(--card-ink);
}
.large .pcard-art { height: 128px; }
.pcard-ground { position: absolute; left: 20px; right: 20px; bottom: 0; height: 9px; background: color-mix(in srgb, var(--card-ink) 35%, transparent); }
.pcard-portrait { display: block; width: 96px; height: 96px; image-rendering: pixelated; filter: drop-shadow(3px 3px 0 color-mix(in srgb, var(--card-ink) 45%, transparent)); }
.large .pcard-portrait { width: 120px; height: 120px; filter: drop-shadow(4px 4px 0 color-mix(in srgb, var(--card-ink) 45%, transparent)); }
.pcard-img { align-self: center; height: 64px; width: auto; image-rendering: pixelated; }
.large .pcard-img { height: 80px; }

.pcard-cost {
    position: absolute; top: 4px; left: 4px; z-index: 1;
    display: grid; place-items: center; width: 26px; height: 26px; box-sizing: border-box;
    background: var(--card-bits); border: 3px solid var(--card-ink); box-shadow: inset -3px -3px 0 var(--card-bits-bevel);
    color: var(--card-ink); font-family: 'Press Start 2P', monospace; font-size: 10px;
}
.pcard-seal {
    position: absolute; left: 0; right: 0; bottom: 0; z-index: 1; padding: 4px 0; text-align: center;
    background: var(--card-text); color: var(--card-ink); font-family: 'Press Start 2P', monospace; font-size: 10px; line-height: 1;
}

.pcard-head { display: flex; align-items: center; min-height: 28px; gap: 6px; padding: 5px 7px 2px; }
.pcard-name {
    flex: 1; min-width: 0; overflow: hidden; font-size: 18px; line-height: 1; overflow-wrap: anywhere;
    display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2;
}
.large .pcard-name { font-size: 20px; }
.pcard-rar { flex: none; width: 10px; height: 10px; background: var(--r); border: 2px solid var(--card-ink); transform: rotate(45deg); }

.pcard-body { display: flex; flex: 1; flex-direction: column; gap: 6px; padding: 0 7px 7px; }
.pcard-txt { color: var(--card-effect); font-size: 18px; line-height: 1.05; }
.large .pcard-txt { font-size: 18px; }
.pcard-kw { color: var(--card-key); font-weight: 400; }
.pcard-stats { display: flex; justify-content: space-between; align-items: center; margin-top: auto; }
.pcard-stat {
    display: flex; align-items: center; gap: 4px; padding: 3px 6px 3px 4px;
    border: 3px solid var(--card-ink); font-family: 'Press Start 2P', monospace; font-size: 10px; color: var(--card-ink);
}
.pcard-stat.atk { background: var(--card-atk); box-shadow: inset -3px -3px 0 var(--card-atk-bevel); }
.pcard-stat.hp { color: #fff; background: var(--card-hp); box-shadow: inset -3px -3px 0 var(--card-hp-bevel); }
</style>
