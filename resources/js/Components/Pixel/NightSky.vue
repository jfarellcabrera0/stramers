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

// Edificios: [izquierda %, ancho %, alto px].
const buildings = [
    [0, 9, 70], [9, 7, 110], [16, 10, 85], [26, 8, 130], [34, 9, 75], [43, 7, 100],
    [50, 10, 140], [60, 8, 80], [68, 9, 115], [77, 8, 90], [85, 7, 125], [92, 8, 70],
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
            <span v-for="(b, i) in buildings" :key="i" class="night-sky__building" :style="{ left: b[0] + '%', width: b[1] + '%', height: b[2] + 'px' }" />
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
    height: 150px;
}
.night-sky__building {
    position: absolute;
    bottom: 0;
    background-color: var(--shadow);
    background-image: radial-gradient(var(--coin) 1px, transparent 1.5px);
    background-size: 10px 14px;
    opacity: 0.9;
}
@keyframes night-twinkle {
    0%, 100% { opacity: 0.2; }
    50% { opacity: 0.9; }
}
@media (prefers-reduced-motion: reduce) {
    .night-sky__star { animation: none; }
}
:global(html.comfort-reduce-motion) .night-sky__star { animation: none; }
</style>
