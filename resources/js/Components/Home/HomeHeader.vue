<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';

// Cabecera de Inicio (v0.6/25, GAP-095): logo y «STRAMERS» en neón, lema y nick.
defineProps({ nick: { type: String, required: true } });
</script>

<template>
    <header class="text-center" data-testid="brand">
        <ApplicationMark class="mx-auto h-10 w-10 text-neon drop-shadow-[0_0_8px_var(--neon)]" aria-hidden="true" data-testid="brand-logo" />
        <h1 class="mt-2 font-display uppercase text-[22px] tracking-widest text-neon [text-shadow:0_0_6px_var(--neon),0_0_18px_var(--neon)]">STRAMERS</h1>
        <p class="mt-1 text-muted">El juego de cartas del directo</p>
        <p class="mt-1 font-display text-[10px] text-text" data-testid="brand-nick">{{ nick }}</p>
    </header>
</template>
