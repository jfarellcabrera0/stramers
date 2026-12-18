<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import { sound } from '@/Game/ui/sound.js';

// Botón de acción (v0.6/37): con `subtitle` o `icon` pasa a ser «icono · título / subtítulo · flecha» («JUGAR / Partida rápida ›»).
const props = defineProps({
    href: { type: String, default: null },
    method: { type: String, default: 'get' },
    primary: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    icon: { type: String, default: null },
    subtitle: { type: String, default: null },
});

const action = computed(() => !!(props.icon || props.subtitle));
const base =
    'flex min-h-[44px] min-w-[44px] w-full items-center border-[3px] px-3 py-2 font-display text-[10px] uppercase shadow-pixel ' +
    'hover:border-text active:translate-x-[2px] active:translate-y-[2px] active:shadow-none disabled:opacity-50';
const classes = computed(() => [base, action.value ? 'gap-3 text-left' : 'justify-center text-center', props.primary ? 'border-action bg-action text-ink' : 'border-line bg-panel-2 text-text']);
</script>

<template>
    <Link v-if="href" :href="href" :method="method" :as="method === 'get' ? 'a' : 'button'" :class="classes" @click="sound.play('clic')">
        <template v-if="action">
            <PixelIcon v-if="icon" :name="icon" :size="28" class="shrink-0" />
            <span class="min-w-0 flex-1">
                <span class="block font-display text-[14px]" data-testid="action-title"><slot /></span>
                <span v-if="subtitle" class="mt-1 block font-body text-[18px] normal-case" data-testid="action-subtitle">{{ subtitle }}</span>
            </span>
            <PixelIcon name="arrow" :size="24" class="shrink-0" data-testid="action-arrow" />
        </template>
        <slot v-else />
    </Link>
    <button v-else type="button" :disabled="disabled" :class="classes" @click="sound.play('clic')">
        <template v-if="action">
            <PixelIcon v-if="icon" :name="icon" :size="28" class="shrink-0" />
            <span class="min-w-0 flex-1">
                <span class="block font-display text-[14px]" data-testid="action-title"><slot /></span>
                <span v-if="subtitle" class="mt-1 block font-body text-[18px] normal-case" data-testid="action-subtitle">{{ subtitle }}</span>
            </span>
            <PixelIcon name="arrow" :size="24" class="shrink-0" data-testid="action-arrow" />
        </template>
        <slot v-else />
    </button>
</template>
