<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Bell from '@/Components/Notifications/Bell.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

const props = defineProps({
    title: { type: String, default: '' },
    coins: { type: Number, default: 0 },
    unread: { type: Number, default: 0 },
    // Pantallas de segundo nivel: a dónde lleva «Atrás».
    back: { type: String, default: null },
});

const balance = computed(() => props.coins ?? 0);
</script>

<template>
    <header class="fixed inset-x-0 top-0 z-20 border-b-[3px] border-line bg-panel" style="padding-top: env(safe-area-inset-top)">
        <div class="mx-auto flex min-h-[56px] max-w-xl lg:max-w-none items-center gap-2 px-3">
            <Link v-if="back" :href="back" class="flex min-h-[44px] items-center pr-1 text-[18px] text-text" data-testid="top-back">‹ Atrás</Link>
            <Link :href="route('menu')" class="flex min-h-[44px] min-w-[44px] items-center font-display text-[12px] text-live" data-testid="top-logo" aria-label="Inicio">STR</Link>
            <p class="min-w-0 flex-1 truncate font-display text-[12px]" data-testid="top-title">{{ title }}</p>
            <span class="flex items-center gap-1 text-[18px] text-coin" data-testid="top-coins" :aria-label="`Monedas: ${balance}`">
                <PixelIcon name="coins" :size="24" />
                {{ balance }}
            </span>
            <Bell :unread="unread" />
        </div>
    </header>
</template>
