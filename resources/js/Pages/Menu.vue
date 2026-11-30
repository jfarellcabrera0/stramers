<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import GameLayout from '@/Layouts/GameLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import Bell from '@/Components/Notifications/Bell.vue';

const page = usePage();

// Lista declarativa de accesos: una entrada por función (contrato compartido).
// Cada unidad posterior añade la suya; solo se muestra si su ruta existe (CAP07-F01-AC02).
const entries = [
    { key: 'play', label: 'Jugar', route: 'match.store', method: 'post', needsDeck: true },
    { key: 'catalog', label: 'Catálogo', route: 'catalog.index' },
    { key: 'collection', label: 'Colección', route: 'collection.index' },
    { key: 'decks', label: 'Mis mazos', route: 'decks.index' },
    { key: 'friends', label: 'Amigos', route: 'friends.index' },
    { key: 'shop', label: 'Tienda', route: 'shop.index' },
    { key: 'achievements', label: 'Logros', route: 'achievements.index' },
    { key: 'my-profile', label: 'Mi perfil', route: 'players.show', param: 'nick' },
    { key: 'profile', label: 'Perfil', route: 'profile.show' },
    { key: 'admin-cards', label: 'Administrar cartas', route: 'admin.cards.index', adminOnly: true },
];

const visibleEntries = computed(() =>
    entries
        .filter((entry) => route().has(entry.route) && (!entry.adminOnly || page.props.auth.user.is_admin))
        .map((entry) => ({ ...entry, href: entry.param ? route(entry.route, page.props.auth.user[entry.param]) : route(entry.route) })),
);

const player = computed(() => page.props.auth.user.nick);
const coins = computed(() => page.props.coins);
const selectedDeck = computed(() => page.props.selectedDeck);
const warning = computed(() => page.props.flash?.warning);
const unread = computed(() => page.props.notifications?.unread ?? 0);
const currentMatch = computed(() => page.props.currentMatch);
const record = computed(() => page.props.record);
const progress = computed(() => page.props.progress ?? { level: 1, into: 0, needed: 100, ratio: 0, max: false });
const filled = computed(() => Math.floor(progress.value.ratio * 10)); // barra de 10 segmentos

// Dificultad (CAP12-F01): se propone la última usada; la valida y guarda el servidor.
const difficulties = [
    { key: 'easy', label: 'Fácil' },
    { key: 'normal', label: 'Normal' },
    { key: 'hard', label: 'Difícil' },
];
const difficulty = ref(page.props.suggestedDifficulty ?? 'normal');
const recordByDifficulty = computed(() => page.props.recordByDifficulty ?? {});
</script>

<template>
    <GameLayout title="Menú principal">
        <Panel class="mb-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-muted">Jugador</p>
                    <p class="font-display text-[14px]" data-testid="player-name">{{ player }}</p>
                </div>
                <Bell :unread="unread" />
            </div>
            <p class="mt-2">
                <Chip class="!text-coin" data-testid="coins">Monedas: {{ coins }}</Chip>
            </p>
            <p class="mt-2 flex items-center gap-2" data-testid="level">
                <Chip data-testid="level-chip">Nv. {{ progress.level }}</Chip>
                <span class="flex gap-[2px]" role="progressbar" aria-label="Experiencia" aria-valuemin="0" :aria-valuenow="progress.into" :aria-valuemax="progress.needed" data-testid="xp-bar">
                    <span v-for="i in 10" :key="i" :data-filled="i <= filled" :class="['h-3 w-3 border-2 border-line', i <= filled ? 'bg-coin' : 'bg-panel-2']" />
                </span>
                <span class="text-muted" data-testid="xp-text">{{ progress.max ? 'Nivel máximo' : `${progress.into} / ${progress.needed} XP` }}</span>
            </p>
            <p class="mt-2">
                <Chip data-testid="record">V {{ record.wins }} · D {{ record.losses }}</Chip>
                <Chip data-testid="selected-deck">{{ selectedDeck ? `Mazo: ${selectedDeck}` : 'Sin mazo seleccionado' }}</Chip>
            </p>
            <p class="mt-2" data-testid="record-by-difficulty">
                <Chip v-for="d in difficulties" :key="d.key">{{ d.label }} V {{ recordByDifficulty[d.key]?.wins ?? 0 }} · D {{ recordByDifficulty[d.key]?.losses ?? 0 }}</Chip>
            </p>
        </Panel>

        <Panel v-if="warning" class="mb-4" data-testid="warning">
            <p class="text-live">{{ warning }}</p>
        </Panel>

        <nav class="grid gap-3" aria-label="Menú principal">
            <template v-for="entry in visibleEntries" :key="entry.key">
                <!-- «Jugar» necesita un mazo seleccionado (CAP08-F01-AC02). -->
                <!-- Con una partida en curso, «Jugar» pasa a «Continuar partida» (CAP11-F01-AC10). -->
                <PixelButton v-if="entry.key === 'play' && currentMatch" :href="route('match.show', currentMatch)" primary data-testid="entry-continue">
                    Continuar partida
                </PixelButton>
                <PixelButton v-else-if="entry.needsDeck && !selectedDeck" disabled data-testid="play-disabled">Elige un mazo</PixelButton>
                <template v-else>
                    <div v-if="entry.key === 'play'" class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Dificultad">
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
                    <PixelButton :href="entry.href" :method="entry.method ?? 'get'" :data="entry.key === 'play' ? { difficulty } : {}" :primary="entry.needsDeck" :data-testid="`entry-${entry.key}`">
                        {{ entry.label }}
                    </PixelButton>
                </template>
            </template>
            <PixelButton :href="route('logout')" method="post">Cerrar sesión</PixelButton>
        </nav>
    </GameLayout>
</template>
