<script setup>
import { computed } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import { spriteGrid } from '@/Components/Card/sprite';

const props = defineProps({
    profile: { type: Object, required: true },
});

const difficulties = [
    { key: 'easy', label: 'Fácil' },
    { key: 'normal', label: 'Normal' },
    { key: 'hard', label: 'Difícil' },
];

const formatDate = (iso) => new Date(iso).toLocaleDateString('es-ES', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });

// Avatar pixelado: el mismo generador que los sprites de las cartas, con el nick como semilla.
const COLORS = { 1: '#8a5cc7', 2: '#5b3a8c', 3: '#c9a8f0', 4: '#100d16' };
const cells = computed(() =>
    spriteGrid(props.profile.nick.toLowerCase(), 'streamer').flatMap((row, y) => row.map((v, x) => (v ? { x, y, fill: COLORS[v] } : null)).filter(Boolean)),
);
</script>

<template>
    <AppShell :back="route('more')" :title="`Perfil de ${profile.nick}`">
        <Panel class="mb-4">
            <div class="flex items-center gap-3">
                <svg viewBox="0 0 8 8" class="h-16 w-16 border-[3px] border-line bg-panel-2" style="image-rendering: pixelated" shape-rendering="crispEdges" role="img" :aria-label="`Avatar de ${profile.nick}`" data-testid="avatar">
                    <rect v-for="c in cells" :key="`${c.x}-${c.y}`" :x="c.x" :y="c.y" width="1" height="1" :fill="c.fill" />
                </svg>
                <div>
                    <h1 class="font-display uppercase text-[12px]" data-testid="nick">{{ profile.nick }}</h1>
                    <p class="mt-2 flex flex-wrap gap-2">
                        <Chip data-testid="level">Nv. {{ profile.level }}</Chip>
                        <Chip data-testid="joined">Alta: {{ formatDate(profile.joined_at) }}</Chip>
                    </p>
                </div>
            </div>
        </Panel>

        <Panel class="mb-4" data-testid="record">
            <h2 class="font-display uppercase text-[10px]">Victorias y derrotas</h2>
            <p class="mt-2 flex flex-wrap gap-2">
                <Chip v-for="d in difficulties" :key="d.key">{{ d.label }} V {{ profile.record[d.key]?.wins ?? 0 }} · D {{ profile.record[d.key]?.losses ?? 0 }}</Chip>
            </p>
            <p class="mt-2" data-testid="friend-record">Contra amigos V {{ profile.friend_record?.wins ?? 0 }} · D {{ profile.friend_record?.losses ?? 0 }}</p>
        </Panel>

        <Panel class="mb-4">
            <h2 class="font-display uppercase text-[10px]">Colección</h2>
            <p class="mt-2" data-testid="collection">{{ profile.collection.owned }} de {{ profile.collection.total }} cartas</p>
        </Panel>

        <Panel class="mb-4" data-testid="achievements">
            <h2 class="font-display uppercase text-[10px]">Logros: {{ profile.unlocked_count }}</h2>
            <p v-if="profile.achievements.length === 0" class="mt-2 text-muted" data-testid="achievements-empty">Todavía no ha desbloqueado ningún logro</p>
            <ul v-else class="mt-3 grid gap-3 sm:grid-cols-2">
                <li v-for="a in profile.achievements" :key="a.slug" :data-testid="`achievement-${a.slug}`" class="flex items-start gap-3 border-[3px] border-line bg-panel-2 p-2">
                    <span class="text-[32px] leading-none" aria-hidden="true">{{ a.icon }}</span>
                    <div>
                        <h3 class="font-display text-[10px]">{{ a.name }}</h3>
                        <p class="text-muted">{{ a.description }}</p>
                        <p class="text-ok">Desbloqueado el {{ formatDate(a.unlocked_at) }}</p>
                    </div>
                </li>
            </ul>
        </Panel>

        <PixelButton :href="route(profile.own ? 'menu' : 'friends.index')">{{ profile.own ? 'Volver al menú' : 'Volver a amigos' }}</PixelButton>
    </AppShell>
</template>
