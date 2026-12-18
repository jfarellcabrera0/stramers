<script setup>
import { router } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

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

const stateOf = (m) => (m.claimed ? 'claimed' : m.claimable ? 'complete' : 'incomplete');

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
                    <Panel class="flex flex-col gap-2" :data-state="stateOf(mission)">
                        <h2 class="font-display uppercase text-[10px] leading-snug w-full break-normal line-clamp-2" data-testid="title">{{ mission.title }}</h2>
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 min-w-0 flex-1 bg-black/40" role="progressbar" :aria-valuenow="mission.progress" aria-valuemin="0" :aria-valuemax="mission.target">
                                        <div class="h-full bg-accent" :style="{ width: `${Math.min(100, (mission.progress / mission.target) * 100)}%` }" />
                                    </div>
                                    <p class="shrink-0 text-muted" data-testid="progress">{{ mission.progress }}/{{ mission.target }}</p>
                                </div>
                                <p class="mt-1 flex items-start gap-1 text-coin"><PixelIcon :name="mission.reward.pack && !mission.reward.coins ? 'packs' : 'coins'" :size="16" class="shrink-0" data-testid="reward-icon" /><span class="min-w-0 break-words" data-testid="reward">{{ rewardText(mission.reward) }}</span></p>
                            </div>
                            <Chip v-if="mission.claimed" class="w-[132px] shrink-0 justify-center" data-testid="claimed">Recogida</Chip>
                            <div v-else class="w-[132px] shrink-0">
                                <PixelButton :primary="mission.claimable" :disabled="!mission.claimable" data-testid="claim" @click="claim(mission.key)">RECOGER</PixelButton>
                            </div>
                        </div>
                    </Panel>
                </li>
            </ul>
        </section>
    </AppShell>
</template>
