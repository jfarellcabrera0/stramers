<script setup>
import { computed } from 'vue';
import Bell from '@/Components/Notifications/Bell.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { spriteGrid } from '@/Components/Card/sprite';

// Chip del jugador (v0.6/49, CAP20-F01-AC01): avatar, nick, nivel con barra de XP, victorias/derrotas y la campana.
// Las monedas solo se pintan aquí en móvil (sin barra superior); en escritorio ya están en la barra lateral.
const props = defineProps({
    nick: { type: String, required: true },
    coins: { type: Number, default: 0 },
    record: { type: Object, default: () => ({ wins: 0, losses: 0 }) },
    progress: { type: Object, default: () => ({ level: 1, into: 0, needed: 100, ratio: 0, max: false }) },
    unread: { type: Number, default: 0 },
});

const filled = computed(() => Math.floor(props.progress.ratio * 10)); // barra de 10 segmentos

// Avatar pixelado: el mismo generador que el perfil público, con el nick como semilla.
const COLORS = { 1: '#8a5cc7', 2: '#5b3a8c', 3: '#c9a8f0', 4: '#100d16' };
const cells = computed(() =>
    spriteGrid(props.nick.toLowerCase(), 'streamer').flatMap((row, y) => row.map((v, x) => (v ? { x, y, fill: COLORS[v] } : null)).filter(Boolean)),
);
</script>

<template>
    <section class="flex min-w-0 items-start gap-2 lg:col-span-2" data-testid="player-summary">
        <div class="flex min-w-0 flex-1 items-center gap-2 border-[3px] border-line bg-panel/90 p-2 shadow-pixel">
            <svg viewBox="0 0 8 8" class="h-10 w-10 shrink-0 border-2 border-line bg-panel-2" style="image-rendering: pixelated" shape-rendering="crispEdges" role="img" :aria-label="`Avatar de ${nick}`" data-testid="avatar">
                <rect v-for="c in cells" :key="`${c.x}-${c.y}`" :x="c.x" :y="c.y" width="1" height="1" :fill="c.fill" />
            </svg>
            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-[10px]" data-testid="player-name">{{ nick }}</p>
                <div class="mt-1 flex items-center gap-2">
                    <Chip data-testid="level-chip">Nv. {{ progress.level }}</Chip>
                    <span class="flex min-w-0 flex-1 gap-[2px]" role="progressbar" aria-label="Experiencia" aria-valuemin="0" :aria-valuenow="progress.into" :aria-valuemax="progress.needed" data-testid="xp-bar">
                        <span v-for="i in 10" :key="i" :data-filled="i <= filled" :class="['h-2 w-2 min-w-[3px] shrink border border-line', i <= filled ? 'bg-coin' : 'bg-panel-2']" />
                    </span>
                </div>
                <p class="mt-1 truncate text-muted" data-testid="xp-text">{{ progress.max ? 'Nivel máximo' : `${progress.into} / ${progress.needed} XP` }}</p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-1">
                <Chip class="lg:hidden !text-coin" data-testid="coins"><PixelIcon name="coins" :size="16" class="shrink-0" /><span>{{ coins }}</span></Chip>
                <Chip data-testid="record">V {{ record.wins }} · D {{ record.losses }}</Chip>
            </div>
        </div>
        <div class="shrink-0 border-[3px] border-line bg-panel/90 shadow-pixel" data-testid="player-bell">
            <Bell :unread="unread" />
        </div>
    </section>
</template>
