<script setup>
import { computed } from 'vue';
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
    { key: 'profile', label: 'Perfil', route: 'profile.show' },
    { key: 'admin-cards', label: 'Administrar cartas', route: 'admin.cards.index', adminOnly: true },
];

const visibleEntries = computed(() =>
    entries
        .filter((entry) => route().has(entry.route) && (!entry.adminOnly || page.props.auth.user.is_admin))
        .map((entry) => ({ ...entry, href: route(entry.route) })),
);

const player = computed(() => page.props.auth.user.nick);
const coins = computed(() => page.props.coins);
const selectedDeck = computed(() => page.props.selectedDeck);
const warning = computed(() => page.props.flash?.warning);
const unread = computed(() => page.props.notifications?.unread ?? 0);
const currentMatch = computed(() => page.props.currentMatch);
const record = computed(() => page.props.record);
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
            <p class="mt-2">
                <Chip data-testid="record">V {{ record.wins }} · D {{ record.losses }}</Chip>
                <Chip data-testid="selected-deck">{{ selectedDeck ? `Mazo: ${selectedDeck}` : 'Sin mazo seleccionado' }}</Chip>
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
                <PixelButton v-else :href="entry.href" :method="entry.method ?? 'get'" :primary="entry.needsDeck" :data-testid="`entry-${entry.key}`">
                    {{ entry.label }}
                </PixelButton>
            </template>
            <PixelButton :href="route('logout')" method="post">Cerrar sesión</PixelButton>
        </nav>
    </GameLayout>
</template>
