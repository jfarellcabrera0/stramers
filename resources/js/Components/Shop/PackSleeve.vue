<script setup>
import { computed } from 'vue';
import { BASE_EXPANSION, gridRects, isUpcoming } from '@/data/expansions/index.js';
import { RARITY_LABEL } from '@/Components/Card/labels.js';

// Sobre de 240×344 dibujado a partir de un archivo de expansión (v0.6/04).
const props = defineProps({
    expansion: { type: Object, default: () => BASE_EXPANSION },
    rarity: { type: String, default: 'comun' }, // mejor rareza garantizada: colorea el pie
    cards: { type: Number, default: 5 },
    isNew: { type: Boolean, default: false },
});

const RARITY_COLOR = { comun: '#b8c0cc', rara: '#4fa3ff', epica: '#b56cff', legendaria: '#f5a742' };

const emblem = computed(() => {
    const m = props.expansion.emblema;
    if (typeof m === 'string') return { kind: 'path', d: m };
    if (m?.imagen) return { kind: 'image', src: m.imagen };
    return { kind: 'grid', rects: gridRects(m) };
});

const upcoming = computed(() => isUpcoming(props.expansion));

const style = computed(() => ({
    '--c1': props.expansion.colores[0],
    '--c2': props.expansion.colores[1],
    '--c3': props.expansion.colores[2],
    '--acento': props.expansion.acento,
    '--explosion': props.expansion.explosion,
    '--rar': RARITY_COLOR[props.rarity] ?? RARITY_COLOR.comun,
}));

// Posiciones fijas: el dibujo no depende del azar.
const PARTICLE_COUNT = 8;
const particles = Array.from({ length: PARTICLE_COUNT }, (_, i) => ({ left: `${8 + i * 12}%`, delay: `${(i % 4) * 0.6}s` }));
</script>

<template>
    <div
        class="pack-sleeve"
        :class="[`patron-${expansion.patron}`, `part-${expansion.particulas}`, { upcoming }]"
        :style="style"
        :data-expansion="expansion.id"
        :data-pattern="expansion.patron"
        :data-particles="expansion.particulas"
        :data-upcoming="upcoming ? 'true' : null"
        data-testid="pack-sleeve"
    >
        <div class="staple top" aria-hidden="true"></div>
        <div class="body">
            <span v-for="(p, i) in (upcoming ? [] : particles)" :key="i" class="particle" :style="{ left: p.left, animationDelay: p.delay }" aria-hidden="true"></span>
            <span v-if="isNew && !upcoming" class="new" data-testid="pack-new">NUEVO</span>
            <div class="medal" aria-hidden="true">
                <svg v-if="emblem.kind !== 'image'" class="emblem" width="72" height="72" viewBox="0 0 24 24" shape-rendering="crispEdges" :data-kind="emblem.kind" data-testid="pack-emblem">
                    <path v-if="emblem.kind === 'path'" :d="emblem.d" fill="currentColor" fill-rule="evenodd" />
                    <rect v-for="(r, i) in emblem.rects" v-else :key="i" :x="r.x" :y="r.y" :width="r.w" height="1" :fill="r.fill" />
                </svg>
                <img v-else class="emblem" :src="emblem.src" width="72" height="72" alt="" data-kind="image" data-testid="pack-emblem" />
            </div>
            <p class="name" data-testid="pack-name">{{ expansion.nombre }}</p>
            <p class="num">Nº {{ expansion.numero }}</p>
            <p v-if="upcoming" class="soon" data-testid="pack-soon">PRÓXIMAMENTE</p>
            <p v-if="upcoming" class="foot free" data-testid="pack-free">GRATIS PARA TODOS</p>
            <p v-else class="foot" data-testid="pack-foot" :title="RARITY_LABEL[rarity]">{{ cards }} CARTAS</p>
        </div>
        <div class="staple bottom" aria-hidden="true"></div>
    </div>
</template>

<style scoped>
.pack-sleeve {
    position: relative;
    width: 240px;
    max-width: 100%;
    height: 344px;
    display: flex;
    flex-direction: column;
    cursor: pointer;
    filter: drop-shadow(0 8px 6px rgb(0 0 0 / 0.5));
    animation: float 3s ease-in-out infinite, breathe 3s ease-in-out infinite;
    transition: transform 120ms ease-out;
}
.pack-sleeve:hover { animation-play-state: paused; transform: scale(1.07) rotate(2.5deg); }
.pack-sleeve:active { transform: scale(0.97); transition-duration: 80ms; }
.body {
    position: relative;
    flex: 1;
    overflow: hidden;
    border: 3px solid var(--acento);
    background: repeating-linear-gradient(0deg, rgb(0 0 0 / 0.14) 0 1px, transparent 1px 3px), linear-gradient(160deg, var(--c1), var(--c2) 60%, var(--c3));
    color: var(--acento);
    text-align: center;
    animation: shine 3s linear infinite;
}
.staple {
    height: 10px;
    background: var(--acento);
    /* onda cuadrada: bordes dentados */
    --w: 8px;
    mask: repeating-linear-gradient(90deg, #000 0 var(--w), transparent var(--w) calc(var(--w) * 2));
    -webkit-mask: repeating-linear-gradient(90deg, #000 0 var(--w), transparent var(--w) calc(var(--w) * 2));
}
.patron-scan .body::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(0deg, rgb(0 0 0 / 0.18) 0 2px, transparent 2px 6px); }
.patron-cielo .body::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at 50% 0, rgb(255 255 255 / 0.25), transparent 60%); }
.patron-calor .body::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(45deg, rgb(255 120 0 / 0.2) 0 6px, transparent 6px 14px); }
.patron-glitch .body::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(90deg, rgb(255 0 120 / 0.2) 0 4px, rgb(0 255 255 / 0.2) 4px 8px, transparent 8px 20px); }
.patron-cielo .body::after { content: ''; position: absolute; top: 18%; left: -20%; width: 40px; height: 2px; background: #fff; box-shadow: 0 0 6px #fff; rotate: 25deg; animation: meteor 3s linear infinite; }
.patron-calor .body::after { content: ''; position: absolute; inset: auto 0 0; height: 24px; background: repeating-linear-gradient(90deg, var(--explosion) 0 10px, transparent 10px 18px); clip-path: polygon(0 100%, 8% 20%, 16% 100%, 30% 40%, 42% 100%, 58% 10%, 70% 100%, 84% 35%, 100% 100%); opacity: 0.6; }
.patron-glitch .body { animation: shine 3s linear infinite, shake 3s steps(2, end) infinite; }
.patron-glitch .name { text-shadow: 2px 0 #ff2d95, -2px 0 #00e5ff; }
.particle { position: absolute; bottom: 0; width: 4px; height: 4px; background: var(--acento); opacity: 0.8; animation: rise 3.6s linear infinite; }
.part-brasas .particle { background: var(--explosion); }
.part-barras .particle { width: 3px; height: 12px; }
.medal {
    position: relative;
    margin: 40px auto 0;
    width: 112px;
    height: 112px;
    display: grid;
    place-items: center;
    background: var(--c1);
    border: 3px solid var(--acento);
    clip-path: polygon(30% 0, 70% 0, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0 70%, 0 30%);
}
.emblem { width: 72px; height: 72px; image-rendering: pixelated; }
.name { position: relative; margin-top: 16px; font-family: var(--font-display, inherit); font-size: 18px; }
.num { position: relative; margin-top: 4px; font-size: 18px; opacity: 0.8; }
.foot { position: absolute; left: 0; right: 0; bottom: 14px; font-size: 18px; color: var(--rar); }
.new { position: absolute; top: 8px; right: 8px; padding: 2px 6px; font-size: 18px; background: #ff2dd4; color: var(--ink); }
.soon { position: relative; margin-top: 8px; font-size: 18px; }
.foot.free { color: inherit; }
/* Hueco anunciado: gris, sin brillo, flotación ni partículas, y no reacciona al contacto. */
.pack-sleeve.upcoming { --c1: #3a3d44; --c2: #2c2f35; --c3: #202228; --acento: #8b909a; cursor: default; animation: none; filter: grayscale(1) drop-shadow(0 8px 6px rgb(0 0 0 / 0.5)); }
.pack-sleeve.upcoming:hover, .pack-sleeve.upcoming:active { transform: none; }
.pack-sleeve.upcoming .body { animation: none; }
@keyframes float { 50% { translate: 0 -6px; } }
@keyframes breathe { 50% { filter: drop-shadow(0 12px 10px rgb(0 0 0 / 0.35)); } }
@keyframes shine { 0%, 80% { filter: brightness(1); } 90% { filter: brightness(1.3); } 100% { filter: brightness(1); } }
@keyframes meteor { 0%, 70% { transform: translateX(0); opacity: 0; } 75% { opacity: 1; } 100% { transform: translateX(340px) translateY(120px); opacity: 0; } }
@keyframes shake { 0%, 90%, 100% { transform: none; } 93% { transform: translateX(-3px); } 96% { transform: translateX(3px); } }
@keyframes rise { to { transform: translateY(-340px); opacity: 0; } }
@media (prefers-reduced-motion: reduce) {
    .pack-sleeve, .body, .particle, .body::after, .patron-glitch .body { animation: none; transition: none; }
}
</style>
