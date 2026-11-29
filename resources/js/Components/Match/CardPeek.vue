<script setup>
import { onMounted, ref } from 'vue';

// La carta en grande (hoja inferior): al tocar una carta de la mano en el móvil o con pulsación larga en la mesa.
defineProps({
    playLabel: { type: String, default: null }, // si la carta es de la mano: «Jugar» o el motivo por el que no se puede
    canPlay: { type: Boolean, default: false },
});
defineEmits(['close', 'play']);

const play = ref(null);
onMounted(() => play.value?.focus({ preventScroll: true }));
</script>

<template>
    <div class="sheet-back" data-testid="peek" @click.self="$emit('close')">
        <div class="sheet" role="dialog" aria-modal="true" aria-label="Detalle de carta">
            <slot />
            <div class="sheet-actions">
                <button v-if="playLabel" ref="play" class="btn primary" data-testid="peek-play" :disabled="!canPlay" @click="$emit('play')">
                    {{ playLabel }}
                </button>
                <button class="btn" data-testid="peek-close" @click="$emit('close')">Cerrar</button>
            </div>
        </div>
    </div>
</template>
