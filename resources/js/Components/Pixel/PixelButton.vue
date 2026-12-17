<script setup>
import { Link } from '@inertiajs/vue3';
import { sound } from '@/Game/ui/sound.js';

defineProps({
    href: { type: String, default: null },
    method: { type: String, default: 'get' },
    primary: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const base =
    'flex min-h-[44px] min-w-[44px] w-full items-center justify-center border-[3px] px-3 py-2 text-center font-display text-[10px] uppercase shadow-pixel ' +
    'hover:border-text active:translate-x-[2px] active:translate-y-[2px] active:shadow-none disabled:opacity-50';
</script>

<template>
    <Link
        v-if="href"
        :href="href"
        :method="method"
        :as="method === 'get' ? 'a' : 'button'"
        :class="[base, primary ? 'border-action bg-action text-ink' : 'border-line bg-panel-2 text-text']"
        @click="sound.play('clic')"
    >
        <slot />
    </Link>
    <button
        v-else
        type="button"
        :disabled="disabled"
        :class="[base, primary ? 'border-action bg-action text-ink' : 'border-line bg-panel-2 text-text']"
        @click="sound.play('clic')"
    >
        <slot />
    </button>
</template>
