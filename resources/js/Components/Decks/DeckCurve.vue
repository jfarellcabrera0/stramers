<script setup>
import { computed } from 'vue';
import { costCurve } from './curve.js';

const props = defineProps({ cards: Array, active: { type: Number, default: null } });
const emit = defineEmits(['pick']);

const bars = computed(() => costCurve(props.cards));
const top = computed(() => Math.max(1, ...bars.value.map((b) => b.count)));
</script>

<template>
    <div class="flex h-24 items-end gap-1" data-testid="curve" role="group" aria-label="Curva de coste">
        <button
            v-for="bar in bars"
            :key="bar.cost"
            type="button"
            class="flex h-full min-w-[44px] flex-1 flex-col items-center justify-end"
            :aria-pressed="active === bar.cost"
            :aria-label="`Coste ${bar.cost}: ${bar.count} cartas`"
            :data-testid="`curve-bar-${bar.cost}`"
            @click="emit('pick', active === bar.cost ? null : bar.cost)"
        >
            <span class="text-[18px] text-muted">{{ bar.count }}</span>
            <span
                class="w-full border-[2px] border-line"
                :class="active === bar.cost ? 'bg-ok' : 'bg-live'"
                :style="{ height: `${(bar.count / top) * 60}%`, minHeight: bar.count ? '4px' : '0' }"
            ></span>
            <span class="font-display text-[10px]">{{ bar.cost === 7 ? '7+' : bar.cost }}</span>
        </button>
    </div>
</template>
