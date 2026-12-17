<script setup>
import { router } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';

// Misiones diarias y semanales (v0.6/45, GAP-095). El servidor decide el progreso y si se puede recoger.
defineProps({
    missions: { type: Object, default: () => ({ daily: [], weekly: [] }) },
    resets: { type: Object, default: () => ({}) },
});

const sections = [
    { scope: 'daily', title: 'Diarias', hint: 'Se renuevan a medianoche' },
    { scope: 'weekly', title: 'Semanal', hint: 'Se renueva el lunes' },
];

const rewardText = (reward) =>
    [reward.coins > 0 && `+${reward.coins} monedas`, reward.pack && `1 sobre ${reward.pack === 'normal' ? 'Normal' : reward.pack}`].filter(Boolean).join(' y ');

const claim = (key) => router.post(route('missions.claim', key), {}, { preserveScroll: true });
</script>

<template>
    <AppShell :back="route('more')" title="Misiones">
        <section v-for="section in sections" :key="section.scope" class="mb-4" :data-testid="`missions-${section.scope}`">
            <Panel class="mb-3">
                <h1 class="font-display uppercase text-[12px]">{{ section.title }}</h1>
                <p class="mt-1 text-muted">{{ section.hint }}</p>
            </Panel>

            <ul class="grid gap-3">
                <li v-for="mission in missions[section.scope]" :key="mission.key" :data-testid="`mission-${mission.key}`" :data-claimed="mission.claimed ? 'true' : 'false'">
                    <Panel class="flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-display uppercase text-[10px]">{{ mission.title }}</h2>
                            <div class="mt-2 h-2 w-full bg-black/40" role="progressbar" :aria-valuenow="mission.progress" aria-valuemin="0" :aria-valuemax="mission.target">
                                <div class="h-full bg-accent" :style="{ width: `${(mission.progress / mission.target) * 100}%` }" />
                            </div>
                            <p class="mt-1 text-muted" data-testid="progress">{{ mission.progress }}/{{ mission.target }}</p>
                            <p class="text-coin" data-testid="reward">{{ rewardText(mission.reward) }}</p>
                        </div>
                        <Chip v-if="mission.claimed" data-testid="claimed">Recogida</Chip>
                        <PixelButton v-else primary :disabled="!mission.claimable" data-testid="claim" @click="claim(mission.key)">RECOGER</PixelButton>
                    </Panel>
                </li>
            </ul>
        </section>

        <PixelButton :href="route('menu')">Volver al menú</PixelButton>
    </AppShell>
</template>
