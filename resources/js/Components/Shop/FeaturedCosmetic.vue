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

// Destacado de la tienda (v0.6/51): el cosmético nuevo en primer plano. El reloj solo existe con fecha de fin.
const props = defineProps({
    item: { type: Object, required: true },
    endsAt: { type: String, default: null },
    now: { type: Date, default: () => new Date() },
});

const clock = computed(() => remainingLabel(props.endsAt, props.now));
</script>

<template>
    <Panel class="relative overflow-hidden text-center" data-testid="featured">
        <span class="absolute left-0 top-3 bg-action px-3 py-1 font-display text-[10px] uppercase text-ink" data-testid="featured-new">NUEVO</span>
        <div class="mx-auto mt-6 flex h-40 w-28 items-center justify-center border-2 border-line bg-panel-2 font-display text-[10px] uppercase" aria-hidden="true">?</div>
        <h2 class="mt-3 font-display uppercase text-[12px]">{{ item.name }}</h2>
        <p v-if="clock" class="mt-1 text-muted" data-testid="featured-clock">{{ clock }}</p>
        <div class="mx-auto mt-3 max-w-xs"><CosmeticAction :item="item" /></div>
    </Panel>
</template>
