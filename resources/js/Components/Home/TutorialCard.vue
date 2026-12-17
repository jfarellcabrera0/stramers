<script setup>
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// Ofrecimiento del tutorial en Inicio, encima de «Jugar» (CAP22-F01-AC01). Los dos botones son POST: el servidor crea la partida o lo marca saltado.
defineProps({
    startHref: { type: String, required: true },
    skipHref: { type: String, required: true },
});
</script>

<template>
    <Panel data-testid="tutorial-card">
        <h2 class="font-display uppercase text-[10px]">Tutorial</h2>
        <p class="mt-2 text-sm text-muted">Aprende lo básico en una partida corta.</p>
        <div class="mt-3 grid gap-3">
            <PixelButton :href="startHref" method="post" primary class="!min-h-[56px]" data-testid="tutorial-start">Empezar tutorial</PixelButton>
            <PixelButton :href="skipHref" method="post" data-testid="tutorial-skip-offer">Saltar</PixelButton>
        </div>
    </Panel>
</template>
