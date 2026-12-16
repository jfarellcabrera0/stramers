<script setup>
// Capa de efecto de una carta revelada (v0.6/05). Posición absoluta sobre la carta; no captura clics.
defineProps({ rarity: { type: String, required: true }, fx: { type: Object, required: true } });
</script>

<template>
    <div class="fx" :class="`fx-${rarity}`" :data-testid="`fx-${rarity}`" aria-hidden="true">
        <span v-if="fx.halo" class="halo" data-testid="fx-halo"></span>
        <span v-if="fx.ring" class="ring" data-testid="fx-ring"></span>
        <span v-if="fx.wave" class="wave" data-testid="fx-wave"></span>
        <span
            v-for="n in fx.particles"
            :key="n"
            class="part"
            data-testid="fx-particle"
            :style="{ '--a': `${(n - 1) * (360 / fx.particles)}deg` }"
        ></span>
        <span v-if="fx.rays" class="rays" data-testid="fx-rays"></span>
    </div>
</template>

<style scoped>
.fx { position: absolute; inset: 0; pointer-events: none; display: grid; place-items: center; }
.halo { position: absolute; inset: -8px; box-shadow: 0 0 24px 6px #4fa3ff; animation: fade 0.6s steps(4) forwards; }
.ring { position: absolute; inset: 0; border: 3px solid #4fa3ff; animation: grow 0.5s steps(4) forwards; }
.wave { position: absolute; width: 40px; height: 40px; border: 4px solid #b56cff; border-radius: 50%; animation: wave 0.6s steps(5) forwards; }
.part { position: absolute; width: 6px; height: 6px; background: #b56cff; animation: burst 0.6s steps(5) forwards; }
.rays {
    position: absolute; width: 220%; aspect-ratio: 1; z-index: -1;
    background: repeating-conic-gradient(#f5a74255 0 10deg, transparent 10deg 30deg);
    animation: spin 2s linear infinite;
}
@keyframes fade { to { opacity: 0; } }
@keyframes grow { to { transform: scale(1.25); opacity: 0; } }
@keyframes wave { to { transform: scale(6); opacity: 0; } }
@keyframes burst { to { transform: rotate(var(--a)) translateY(-90px); opacity: 0; } }
@keyframes spin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) {
    .halo, .ring, .wave, .part, .rays { animation: none; }
}
</style>
