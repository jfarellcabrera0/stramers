<script setup>
import AppShell from "@/Layouts/AppShell.vue";
import PixelButton from "@/Components/Pixel/PixelButton.vue";
import { comfort, setComfort, vibrate } from "@/composables/useComfort.js";

// Ajustes de comodidad (v0.6/09, GAP-090): se guardan en el dispositivo.
const SWITCHES = [
    {
        key: "vibration",
        label: "Vibración",
        hint: "Al elegir, impactar y morir.",
    },
    {
        key: "fastAnimations",
        label: "Animaciones rápidas",
        hint: "Los ataques duran 0,3 s.",
    },
    {
        key: "reduceMotion",
        label: "Reducir movimiento",
        hint: "Sin temblor ni destellos.",
    },
    { key: "sound", label: "Sonido", hint: "Efectos y música." },
    {
        key: "leftHanded",
        label: "Mano izquierda",
        hint: "FIN DE TURNO pasa a la izquierda.",
    },
    {
        key: "largeText",
        label: "Texto grande",
        hint: "Más grande en las cartas.",
    },
];
</script>

<template>
    <AppShell title="Ajustes">
        <div class="grid gap-3 overflow-x-hidden" data-testid="settings">
            <button
                v-for="item in SWITCHES"
                :key="item.key"
                type="button"
                role="switch"
                :aria-checked="comfort[item.key] ? 'true' : 'false'"
                :data-testid="`setting-${item.key}`"
                class="flex min-h-[44px] w-full items-center justify-between gap-3 border-[3px] border-line bg-panel-2 px-3 py-2 text-left"
                @click="setComfort(item.key, !comfort[item.key])"
            >
                <span class="min-w-0">
                    <span class="block">{{ item.label }}</span>
                    <span class="block text-sm opacity-70">{{
                        item.hint
                    }}</span>
                </span>
                <span
                    aria-hidden="true"
                    class="relative h-6 w-11 shrink-0 border-[3px]"
                    :class="
                        comfort[item.key]
                            ? 'border-action bg-action'
                            : 'border-line bg-panel'
                    "
                >
                    <span
                        class="absolute top-0 h-[18px] w-[18px] bg-text"
                        :class="comfort[item.key] ? 'right-0' : 'left-0'"
                    ></span>
                </span>
            </button>
            <PixelButton
                class="border-dashed"
                data-testid="test-vibration"
                @click="vibrate(200)"
                >Probar vibración</PixelButton
            >
        </div>
    </AppShell>
</template>
