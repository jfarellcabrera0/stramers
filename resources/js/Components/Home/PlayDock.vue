<script setup>
import { ref } from 'vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// JUGAR (CAP20-F01-AC01, v0.6/49). Con una partida abierta pasa a «Continuar partida» (CAP20-F01-AC02, CAP11-F01-AC10).
// Bajo «Partida rápida» una línea con el mazo y la dificultad que, al tocarla, deja cambiarlos (CAP12-F01).
const props = defineProps({
    selectedDeck: { type: String, default: null },
    currentMatch: { type: [Number, String], default: null },
    suggestedDifficulty: { type: String, default: 'normal' },
    playHref: { type: String, required: true },
    continueHref: { type: String, default: null },
    friendsHref: { type: String, required: true },
    decksHref: { type: String, required: true },
});

const difficulties = [
    { key: 'easy', label: 'Fácil' },
    { key: 'normal', label: 'Normal' },
    { key: 'hard', label: 'Difícil' },
];
const difficulty = ref(props.suggestedDifficulty); // se propone la última usada; la valida y guarda el servidor
const label = () => difficulties.find((d) => d.key === difficulty.value)?.label ?? '';
const open = ref(false);
</script>

<template>
    <div class="grid gap-2" data-testid="play-card">
        <PixelButton v-if="currentMatch" :href="continueHref" primary icon="play" subtitle="Tu partida sigue abierta" class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="entry-continue">Continuar partida</PixelButton>
        <template v-else>
            <PixelButton v-if="!selectedDeck" disabled icon="play" subtitle="Selecciona un mazo en MAZOS" class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="play-disabled">Elige un mazo</PixelButton>
            <PixelButton v-else :href="playHref" method="post" :data="{ difficulty }" primary icon="play" subtitle="Partida rápida" class="!min-h-[76px] !min-w-[min(358px,100%)]" data-testid="entry-play">JUGAR</PixelButton>

            <button
                type="button"
                class="flex min-h-[44px] w-full min-w-0 items-center justify-between gap-2 border-2 border-line bg-panel/90 px-3 text-left text-[18px] text-muted hover:border-text"
                :aria-expanded="open"
                data-testid="play-settings"
                @click="open = !open"
            >
                <span class="min-w-0 truncate"><span class="text-text" data-testid="selected-deck">{{ selectedDeck ? `Mazo: ${selectedDeck}` : 'Sin mazo seleccionado' }}</span> · {{ label() }}</span>
                <span aria-hidden="true">{{ open ? '▲' : '▼' }}</span>
            </button>
            <div v-show="open" class="grid gap-2 border-2 border-line bg-panel/90 p-2" data-testid="play-options">
                <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Dificultad" data-testid="difficulty">
                    <button
                        v-for="d in difficulties"
                        :key="d.key"
                        type="button"
                        role="radio"
                        :aria-checked="difficulty === d.key"
                        :data-testid="`difficulty-${d.key}`"
                        :class="['min-h-[44px] border-2 px-2 font-display text-[10px]', difficulty === d.key ? 'border-text bg-panel text-text' : 'border-line bg-panel-2 text-muted']"
                        @click="difficulty = d.key"
                    >
                        {{ d.label }}
                    </button>
                </div>
                <PixelButton :href="decksHref" data-testid="deck-change">Cambiar de mazo</PixelButton>
            </div>
        </template>
        <PixelButton :href="friendsHref" data-testid="entry-friend">Jugar contra un amigo</PixelButton>
    </div>
</template>
