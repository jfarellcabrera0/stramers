<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

// Rastro punteado desde la criatura elegida a cada objetivo posible mientras se elige (v0.6/53). Solo visual.
const props = defineProps({
    from: { type: Number, default: null }, // uid de la criatura que ataca
    targets: { type: Set, required: true }, // uids (o 'face') que se pueden atacar
    root: { type: Object, default: null }, // elemento que contiene la mesa
});

const lines = ref([]);
const box = ref({ w: 0, h: 0 });

const center = (el, host) => {
    const r = el.getBoundingClientRect();

    return { x: r.left - host.left + r.width / 2, y: r.top - host.top + r.height / 2 };
};

const measure = async () => {
    await nextTick();
    const table = props.root?.querySelector?.('#table');
    const src = props.from !== null ? table?.querySelector(`[data-unit="${props.from}"]`) : null;
    if (!table || !src) {
        lines.value = [];

        return;
    }
    const host = table.getBoundingClientRect();
    box.value = { w: host.width, h: host.height };
    const a = center(src, host);
    lines.value = [...props.targets].flatMap((t) => {
        const el = table.querySelector(t === 'face' ? '[data-face]' : `[data-unit="${t}"]`);
        if (!el) return [];
        const b = center(el, host);

        return [{ key: String(t), x1: a.x, y1: a.y, x2: b.x, y2: b.y }];
    });
};

watch(() => [props.from, props.targets], measure, { deep: true });
onMounted(() => window.addEventListener('resize', measure));
onBeforeUnmount(() => window.removeEventListener('resize', measure));
</script>

<template>
    <svg v-if="lines.length" class="attack-trail" :viewBox="`0 0 ${box.w} ${box.h}`" aria-hidden="true" data-testid="attack-trail">
        <line v-for="l in lines" :key="l.key" :x1="l.x1" :y1="l.y1" :x2="l.x2" :y2="l.y2" />
    </svg>
</template>
