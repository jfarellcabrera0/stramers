<script setup>
import AppShell from '@/Layouts/AppShell.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { comfort, setComfort, vibrate } from '@/composables/useComfort.js';

// Ajustes de comodidad (v0.6/09, GAP-090): se guardan en el dispositivo.
const SWITCHES = [
    { key: 'vibration', label: 'Vibración', hint: 'Al elegir, impactar y morir.' },
    { key: 'fastAnimations', label: 'Animaciones rápidas', hint: 'Los ataques duran 0,3 s.' },
    { key: 'reduceMotion', label: 'Reducir movimiento', hint: 'Sin temblor ni destellos.' },
    { key: 'sound', label: 'Sonido', hint: 'Efectos y música.' },
    { key: 'leftHanded', label: 'Mano izquierda', hint: 'FIN DE TURNO pasa a la izquierda.' },
    { key: 'largeText', label: 'Texto grande', hint: 'Más grande en las cartas.' },
];
</script>

<template>
    <AppShell title="Ajustes" :back="route('more')">
        <div class="grid gap-3 overflow-x-hidden" data-testid="settings">
            <div v-for="item in SWITCHES" :key="item.key" class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div>{{ item.label }}</div>
                    <div class="text-sm opacity-70">{{ item.hint }}</div>
                </div>
                <PixelButton :primary="comfort[item.key]" :aria-pressed="comfort[item.key]" :aria-label="item.label" :data-testid="`setting-${item.key}`" @click="setComfort(item.key, !comfort[item.key])">
                    {{ comfort[item.key] ? 'Sí' : 'No' }}
                </PixelButton>
            </div>
            <PixelButton data-testid="test-vibration" @click="vibrate(200)">Probar vibración</PixelButton>
        </div>
    </AppShell>
</template>
