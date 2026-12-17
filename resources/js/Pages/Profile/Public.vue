<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Card from '@/Components/Card/Card.vue';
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

// Página de la cuenta de Jetstream (nick, correo): se rotula «Cuenta», no «Perfil» (GAP-071).
const ACCOUNT_URL = '/user/profile';

// Favoritas (v0.6/33, GAP-095): hasta 3 cartas de las que tiene, en el orden en que las marca.
const MAX_FAVORITES = 3;
const editing = ref(false);
const picked = ref([]);
const startEdit = () => {
    picked.value = props.profile.favorites.map((c) => c.slug);
    editing.value = true;
};
const toggle = (slug) => {
    if (picked.value.includes(slug)) picked.value = picked.value.filter((s) => s !== slug);
    else if (picked.value.length < MAX_FAVORITES) picked.value = [...picked.value, slug];
};
const saveFavorites = () => router.put(route('profile.favorites.update'), { cards: picked.value }, { preserveScroll: true, onSuccess: () => (editing.value = false) });
</script>

<template>
    <AppShell :back="route('more')" :title="`Perfil de ${profile.nick}`">
        <Panel class="mb-4">
            <div class="flex items-center gap-3">
                <svg viewBox="0 0 8 8" class="h-16 w-16 border-[3px] border-line bg-panel-2" style="image-rendering: pixelated" shape-rendering="crispEdges" role="img" :aria-label="`Avatar de ${profile.nick}`" :data-frame="profile.equipped?.frame" :data-avatar="profile.equipped?.avatar" data-testid="avatar">
                    <rect v-for="c in cells" :key="`${c.x}-${c.y}`" :x="c.x" :y="c.y" width="1" height="1" :fill="c.fill" />
                </svg>
                <div>
                    <h1 class="font-display uppercase text-[12px]" data-testid="nick">{{ profile.nick }}</h1>
                    <p class="mt-2 flex flex-wrap gap-2">
                        <Chip data-testid="level">Nv. {{ profile.level }}</Chip>
                        <Chip data-testid="joined">Alta: {{ formatDate(profile.joined_at) }}</Chip>
                    </p>
                    <div class="mt-2 h-2 w-40 border-2 border-line bg-panel-2" role="progressbar" :aria-valuenow="Math.round(profile.level_ratio * 100)" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso de nivel" data-testid="level-bar">
                        <div class="h-full bg-ok" :style="{ width: `${Math.round(profile.level_ratio * 100)}%` }"></div>
                    </div>
                </div>
            </div>
            <div v-if="profile.own" class="mt-3 flex flex-wrap gap-2">
                <PixelButton :href="ACCOUNT_URL" data-testid="edit-profile">Editar cuenta</PixelButton>
                <PixelButton :href="route('settings.index')" data-testid="settings">Ajustes</PixelButton>
            </div>
        </Panel>

        <Panel class="mb-4" data-testid="stats">
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <li><span class="block font-display text-[14px]" data-testid="stat-played">{{ profile.stats.played }}</span>Partidas</li>
                <li><span class="block font-display text-[14px]" data-testid="stat-wins">{{ profile.stats.wins }}</span>Victorias</li>
                <li><span class="block font-display text-[14px]" data-testid="stat-rate">{{ profile.stats.win_rate }}%</span>% de victorias</li>
                <li><span class="block font-display text-[14px]" data-testid="stat-streak">{{ profile.stats.streak }}</span>Racha</li>
            </ul>
        </Panel>

        <Panel class="mb-4" data-testid="favorites">
            <h2 class="font-display uppercase text-[10px]">Cartas favoritas</h2>
            <p v-if="profile.favorites.length === 0" class="mt-2 text-muted" data-testid="favorites-empty">Sin cartas favoritas</p>
            <ul v-else class="mt-3 flex flex-wrap gap-3">
                <li v-for="c in profile.favorites" :key="c.slug" :data-testid="`favorite-${c.slug}`"><Card :card="c" /></li>
            </ul>
            <template v-if="profile.own">
                <PixelButton v-if="!editing" class="mt-3" data-testid="edit-favorites" @click="startEdit">Elegir favoritas</PixelButton>
                <div v-else class="mt-3" data-testid="favorites-picker">
                    <p class="text-muted">Elige hasta {{ MAX_FAVORITES }} ({{ picked.length }}/{{ MAX_FAVORITES }})</p>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        <li v-for="c in profile.owned_cards" :key="c.slug">
                            <button type="button" :aria-pressed="picked.includes(c.slug)" :aria-label="c.name" :data-testid="`pick-${c.slug}`" class="border-[3px] p-1" :class="picked.includes(c.slug) ? 'border-ok' : 'border-line'" @click="toggle(c.slug)">
                                <Card :card="c" />
                            </button>
                        </li>
                    </ul>
                    <PixelButton primary class="mt-3" data-testid="save-favorites" @click="saveFavorites">Guardar</PixelButton>
                </div>
            </template>
        </Panel>

        <Panel class="mb-4" data-testid="badges">
            <h2 class="font-display uppercase text-[10px]">Insignias</h2>
            <ul class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
                <li v-for="b in profile.badges" :key="b.slug" :data-testid="`badge-${b.slug}`" :data-unlocked="b.unlocked" class="border-[3px] border-line bg-panel-2 p-2 text-center" :class="{ 'opacity-50 grayscale': !b.unlocked }">
                    <span class="text-[28px] leading-none" aria-hidden="true">{{ b.unlocked ? b.icon : '🔒' }}</span>
                    <span class="block text-[12px]">{{ b.name }}</span>
                    <span v-if="!b.unlocked" class="sr-only">Pendiente</span>
                </li>
            </ul>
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
