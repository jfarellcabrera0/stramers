<script setup>
// Fondo «Noche de directo» (v0.6/50): degradado violeta, estrellas de píxel y, si se pide, la silueta de la ciudad con ventanas encendidas.
// Va detrás de todo y no recibe toques. El parpadeo se apaga con prefers-reduced-motion y con «Reducir movimiento» (useComfort).
defineProps({
    city: { type: Boolean, default: false },
});

// Posiciones fijas (en %) para que el render sea estable; `d` desfasa el parpadeo.
const stars = Array.from({ length: 28 }, (_, i) => ({
    x: (i * 37 + 11) % 97,
    y: (i * 53 + 7) % 62,
    big: i % 5 === 0,
    d: (i % 7) * 0.6,
}));

// Ciudad (v0.6/56): dos capas de edificios, semilla fija para que cada carga pinte lo mismo.
// Un solo elemento por edificio: tejado escalonado o antena con clip-path y ventanas con box-shadow.
const WINDOW_COLORS = ['#ffd84a', '#3de8ff', '#ff4fd8'];
function rng(seed) {
    let a = seed;
    return () => {
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function makeLayer(seed, count, minH, maxH, lit) {
    const r = rng(seed);
    return Array.from({ length: count }, (_, i) => {
        const w = 5 * Math.round((34 + r() * 36) / 5);
        const h = Math.round(minH + r() * (maxH - minH));
        const roof = ['flat', 'step', 'antenna'][Math.floor(r() * 3)];
        const cols = Math.floor((w - 6) / 9);
        const rows = Math.floor((h - 14) / 12);
        const shadows = [];
        for (let c = 0; c < cols; c++) {
            for (let k = 0; k < rows; k++) {
                if (r() < lit) shadows.push(`${c * 9}px ${k * 12}px 0 ${WINDOW_COLORS[Math.floor(r() * 3)]}`);
            }
        }
        const clip = roof === 'step'
            ? 'polygon(0 100%, 0 14px, 30% 14px, 30% 0, 70% 0, 70% 14px, 100% 14px, 100% 100%)'
            : roof === 'antenna'
                ? 'polygon(0 100%, 0 14px, 48% 14px, 48% 0, 54% 0, 54% 14px, 100% 14px, 100% 100%)'
                : 'none';
        return { left: ((i + r() * 0.6) / count) * 100, w, h, clip, shadows: shadows.join(',') };
    });
}

const farBuildings = makeLayer(7, 11, 70, 130, 0.25);
const nearBuildings = makeLayer(21, 10, 40, 95, 0.4);
const layers = [
    { key: 'far', items: farBuildings },
    { key: 'near', items: nearBuildings },
];
</script>

<template>
    <div class="night-sky" :class="{ 'night-sky--city': city }" aria-hidden="true" data-testid="night-sky">
        <span
            v-for="(s, i) in stars"
            :key="i"
            class="night-sky__star"
            :class="{ 'night-sky__star--big': s.big }"
            data-testid="night-star"
            :style="{ left: s.x + '%', top: s.y + '%', animationDelay: s.d + 's' }"
        />
        <div v-if="city" class="night-sky__city" data-testid="night-city">
            <div class="night-sky__haze" />
            <div v-for="layer in layers" :key="layer.key" class="night-sky__layer" :class="'night-sky__layer--' + layer.key" :data-testid="'night-layer-' + layer.key">
                <span
                    v-for="(b, i) in layer.items"
                    :key="i"
                    class="night-sky__building"
                    data-testid="night-building"
                    :style="{ left: b.left + '%', width: b.w + 'px', height: b.h + 'px', clipPath: b.clip, '--windows': b.shadows || '0 0 0 transparent' }"
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
.night-sky {
    position: fixed;
    inset: 0;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
    background: linear-gradient(180deg, #2a1a66 0%, var(--panel) 45%, var(--ink) 100%);
}
.night-sky__star {
    position: absolute;
    width: 2px;
    height: 2px;
    background: var(--text);
    opacity: 0.35;
    animation: night-twinkle 4.8s ease-in-out infinite;
}
.night-sky__star--big { width: 4px; height: 4px; background: var(--neon); }
.night-sky--city .night-sky__star { opacity: 0.7; }
.night-sky__city {
    position: absolute;
    inset-inline: 0;
    bottom: 0;
    height: 190px;
}
.night-sky__haze {
    position: absolute;
    inset-inline: 0;
    bottom: 0;
    height: 190px;
    background: linear-gradient(180deg, transparent 0%, rgba(181, 108, 255, 0.35) 100%);
}
.night-sky__layer { position: absolute; inset: 0; }
.night-sky__building {
    position: absolute;
    bottom: 0;
    background: var(--shadow);
}
.night-sky__layer--far .night-sky__building { background: #1d1450; opacity: 0.95; }
.night-sky__layer--near .night-sky__building { background: #0f0a2c; }
.night-sky__building::after {
    content: '';
    position: absolute;
    left: 4px;
    bottom: 6px;
    width: 4px;
    height: 6px;
    box-shadow: var(--windows);
    transform: scaleY(-1);
    transform-origin: 50% 50%;
    animation: night-window 6s steps(2, jump-none) infinite;
}
@keyframes night-window {
    0%, 92% { opacity: 1; }
    96% { opacity: 0.55; }
}
@keyframes night-twinkle {
    0%, 100% { opacity: 0.2; }
    50% { opacity: 0.9; }
}
@media (prefers-reduced-motion: reduce) {
    .night-sky__star, .night-sky__building::after { animation: none; }
}
:global(html.comfort-reduce-motion) .night-sky__star { animation: none; }
:global(html.comfort-reduce-motion) .night-sky__building::after { animation: none; }
</style>
