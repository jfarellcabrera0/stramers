<script setup>
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';

defineProps({
    achievements: { type: Array, default: () => [] },
    unlockedCount: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
});

const formatDate = (iso) => new Date(iso).toLocaleDateString('es-ES', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <AppShell :back="route('more')" title="Logros">
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Logros</h1>
            <p class="mt-2">
                <Chip data-testid="counter">{{ unlockedCount }} de {{ total }}</Chip>
            </p>
        </Panel>

        <ul class="mb-4 grid gap-3 sm:grid-cols-2" data-testid="achievement-grid">
            <li
                v-for="achievement in achievements"
                :key="achievement.slug"
                :data-testid="`achievement-${achievement.slug}`"
                :data-unlocked="achievement.unlocked_at ? 'true' : 'false'"
            >
                <Panel class="flex h-full items-start gap-3" :class="{ 'opacity-50 grayscale': !achievement.unlocked_at }">
                    <span class="text-[32px] leading-none" aria-hidden="true" style="image-rendering: pixelated">{{ achievement.icon }}</span>
                    <div>
                        <h2 class="font-display uppercase text-[10px]">{{ achievement.name }}</h2>
                        <p class="text-muted">{{ achievement.description }}</p>
                        <p v-if="achievement.unlocked_at" class="text-ok">Desbloqueado el {{ formatDate(achievement.unlocked_at) }}</p>
                        <p v-else class="text-muted">Bloqueado</p>
                        <p class="text-coin">+{{ achievement.reward }} monedas</p>
                    </div>
                </Panel>
            </li>
        </ul>

        <PixelButton :href="route('menu')">Volver al menú</PixelButton>
    </AppShell>
</template>
