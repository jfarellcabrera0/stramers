<script setup>
import { ref } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// Tarjeta «Jugar» (CAP20-F01-AC01). Con una partida en curso pasa a «Continuar partida» (CAP20-F01-AC02, CAP11-F01-AC10).
const props = defineProps({
    hasDeck: { type: Boolean, default: false },
    currentMatch: { type: [Number, String], default: null },
    suggestedDifficulty: { type: String, default: 'normal' },
    playHref: { type: String, required: true },
    continueHref: { type: String, default: null },
    friendsHref: { type: String, required: true },
});

// Dificultad (CAP12-F01): se propone la última usada; la valida y guarda el servidor.
const difficulties = [
    { key: 'easy', label: 'Fácil' },
    { key: 'normal', label: 'Normal' },
    { key: 'hard', label: 'Difícil' },
];
const difficulty = ref(props.suggestedDifficulty);
</script>

<template>
    <Panel data-testid="play-card">
        <h2 class="font-display uppercase text-[10px]">Jugar</h2>
        <div class="mt-3 grid gap-3">
            <PixelButton v-if="currentMatch" :href="continueHref" primary class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="entry-continue">Continuar partida</PixelButton>
            <template v-else>
                <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Dificultad">
                    <button
                        v-for="d in difficulties"
                        :key="d.key"
                        type="button"
                        role="radio"
                        :aria-checked="difficulty === d.key"
                        :data-testid="`difficulty-${d.key}`"
                        :class="['min-h-[44px] border-[3px] px-1 font-display text-[10px] shadow-pixel', difficulty === d.key ? 'border-text bg-panel text-text' : 'border-line bg-panel-2 text-muted']"
                        @click="difficulty = d.key"
                    >
                        {{ d.label }}
                    </button>
                </div>
                <!-- «Jugar» necesita un mazo seleccionado (CAP08-F01-AC02). -->
                <PixelButton v-if="!hasDeck" disabled class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="play-disabled">Elige un mazo</PixelButton>
                <PixelButton v-else :href="playHref" method="post" :data="{ difficulty }" primary class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="entry-play">Partida rápida</PixelButton>
            </template>
            <PixelButton :href="friendsHref" data-testid="entry-friend">Jugar contra un amigo</PixelButton>
        </div>
    </Panel>
</template>
