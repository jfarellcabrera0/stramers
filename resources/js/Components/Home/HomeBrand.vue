<script setup>
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Logo de Inicio (v0.6/49): monitor de píxel, «STRAMERS» en lima y el lema. Sin nick: el nick vive en el chip del jugador.
</script>

<template>
    <header class="flex items-center gap-3" data-testid="brand">
        <span class="grid h-14 w-14 shrink-0 place-items-center border-[3px] border-line bg-panel-2 text-live-text shadow-pixel lg:h-16 lg:w-16">
            <PixelIcon name="monitor" :size="40" data-testid="brand-logo" />
        </span>
        <div class="min-w-0">
            <h1 class="font-display text-[22px] uppercase tracking-widest text-action [text-shadow:0_0_6px_var(--action),0_0_16px_var(--action)] lg:text-[28px]">STRAMERS</h1>
            <p class="mt-1 text-muted">El juego de cartas del directo</p>
        </div>
    </header>
</template>
