<script setup>
import { computed } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { spriteGrid } from '@/Components/Card/sprite';

// Resumen del jugador en una sola tarjeta (CAP20-F01-AC01): avatar, nick, nivel con barra, monedas y mazo seleccionado.
const props = defineProps({
    nick: { type: String, required: true },
    coins: { type: Number, default: 0 },
    selectedDeck: { type: String, default: null },
    record: { type: Object, default: () => ({ wins: 0, losses: 0 }) },
    progress: { type: Object, default: () => ({ level: 1, into: 0, needed: 100, ratio: 0, max: false }) },
});

const filled = computed(() => Math.floor(props.progress.ratio * 10)); // barra de 10 segmentos

// Avatar pixelado: el mismo generador que el perfil público, con el nick como semilla.
const COLORS = { 1: '#8a5cc7', 2: '#5b3a8c', 3: '#c9a8f0', 4: '#100d16' };
const cells = computed(() =>
    spriteGrid(props.nick.toLowerCase(), 'streamer').flatMap((row, y) => row.map((v, x) => (v ? { x, y, fill: COLORS[v] } : null)).filter(Boolean)),
);
</script>

<template>
    <Panel class="!p-3" data-testid="player-summary">
        <div class="flex items-center gap-3">
            <svg viewBox="0 0 8 8" class="h-14 w-14 shrink-0 border-[3px] border-line bg-panel-2" style="image-rendering: pixelated" shape-rendering="crispEdges" role="img" :aria-label="`Avatar de ${nick}`" data-testid="avatar">
                <rect v-for="c in cells" :key="`${c.x}-${c.y}`" :x="c.x" :y="c.y" width="1" height="1" :fill="c.fill" />
            </svg>
            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-[12px]" data-testid="player-name">{{ nick }}</p>
                <p class="mt-2 flex items-center gap-2" data-testid="level">
                    <Chip data-testid="level-chip">Nv. {{ progress.level }}</Chip>
                    <span class="flex gap-[2px]" role="progressbar" aria-label="Experiencia" aria-valuemin="0" :aria-valuenow="progress.into" :aria-valuemax="progress.needed" data-testid="xp-bar">
                        <span v-for="i in 10" :key="i" :data-filled="i <= filled" :class="['h-3 w-3 border-2 border-line', i <= filled ? 'bg-coin' : 'bg-panel-2']" />
                    </span>
                </p>
                <p class="mt-1 text-muted" data-testid="xp-text">{{ progress.max ? 'Nivel máximo' : `${progress.into} / ${progress.needed} XP` }}</p>
            </div>
        </div>
        <p class="mt-3 flex flex-wrap gap-2">
            <Chip class="!text-coin" data-testid="coins"><PixelIcon name="coins" :size="16" />Monedas: {{ coins }}</Chip>
            <Chip data-testid="record">V {{ record.wins }} · D {{ record.losses }}</Chip>
            <Chip data-testid="selected-deck">{{ selectedDeck ? `Mazo: ${selectedDeck}` : 'Sin mazo seleccionado' }}</Chip>
        </p>
    </Panel>
</template>
