<script>
/** «Quedan N d N h», o null si no hay fecha de fin o ya pasó (sin reloj). */
export function remainingLabel(endsAt, now = new Date()) {
    if (!endsAt) return null;
    const ms = new Date(endsAt).getTime() - new Date(now).getTime();
    if (!(ms > 0)) return null;
    const hours = Math.floor(ms / 3_600_000);
    return `Quedan ${Math.floor(hours / 24)} d ${hours % 24} h`;
}
</script>

<script setup>
import { computed } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import CosmeticAction from '@/Components/Shop/CosmeticAction.vue';
import CosmeticPreview, { expansionFor } from '@/Components/Shop/CosmeticPreview.vue';

// Destacado de la tienda (v0.6/51): el cosmético nuevo en primer plano. El reloj solo existe con fecha de fin.
const props = defineProps({
    item: { type: Object, required: true },
    endsAt: { type: String, default: null },
    now: { type: Date, default: () => new Date() },
});

const exp = computed(() => expansionFor(props.item.slug));
const clock = computed(() => remainingLabel(props.endsAt, props.now));
</script>

<template>
    <Panel class="relative overflow-hidden text-center" data-testid="featured">
        <span class="absolute left-0 top-3 bg-action px-3 py-1 font-display text-[10px] uppercase text-ink" data-testid="featured-new">NUEVO</span>
        <div class="mt-8 flex flex-col items-center gap-4 sm:flex-row sm:justify-center sm:gap-8">
            <CosmeticPreview :item="item" :size="150" />
            <div class="sm:text-left">
                <p class="font-display uppercase text-[10px]" :style="{ color: exp.acento }" data-testid="featured-expansion">Expansión {{ String(exp.numero).padStart(2, '0') }}</p>
                <h2 class="mt-2 font-display uppercase text-[14px]">{{ item.name }}</h2>
        <p v-if="clock" class="mt-1 text-muted" data-testid="featured-clock">{{ clock }}</p>
        <div class="mx-auto mt-3 w-[220px] sm:mx-0"><CosmeticAction :item="item" /></div>
            </div>
        </div>
    </Panel>
</template>
