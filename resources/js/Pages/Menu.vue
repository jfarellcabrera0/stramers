<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import GameLayout from '@/Layouts/GameLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';

const page = usePage();

// Lista declarativa de accesos: una entrada por función (contrato compartido).
// Cada unidad posterior añade la suya; solo se muestra si su ruta existe (CAP07-F01-AC02).
const entries = [
    { key: 'play', label: 'Jugar', route: 'match.play' },
    { key: 'catalog', label: 'Catálogo', route: 'catalog.index' },
    { key: 'collection', label: 'Colección', route: 'collection.index' },
    { key: 'decks', label: 'Mis mazos', route: 'decks.index' },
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
</script>

<template>
    <GameLayout title="Menú principal">
        <Panel class="mb-4">
            <p class="text-muted">Jugador</p>
            <p class="font-display text-[14px]" data-testid="player-name">{{ player }}</p>
            <p class="mt-2">
                <Chip class="!text-coin" data-testid="coins">Monedas: {{ coins }}</Chip>
            </p>
            <p class="mt-2">
                <Chip data-testid="selected-deck">{{ selectedDeck ? `Mazo: ${selectedDeck}` : 'Sin mazo seleccionado' }}</Chip>
            </p>
        </Panel>

        <nav class="grid gap-3" aria-label="Menú principal">
            <PixelButton v-for="entry in visibleEntries" :key="entry.key" :href="entry.href">
                {{ entry.label }}
            </PixelButton>
            <PixelButton :href="route('logout')" method="post">Cerrar sesión</PixelButton>
        </nav>
    </GameLayout>
</template>
