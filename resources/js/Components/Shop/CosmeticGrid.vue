<script setup>
import { computed } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import CosmeticAction from '@/Components/Shop/CosmeticAction.vue';
import CosmeticPreview from '@/Components/Shop/CosmeticPreview.vue';

// Rejilla de dos columnas de cosméticos (v0.6/46, v0.6/51, GAP-095). No dan ventaja en partida.
// `kind` filtra por tipo (una pestaña = un tipo).
const props = defineProps({
    items: { type: Array, required: true },
    kind: { type: String, default: null },
});

const shown = computed(() => (props.kind ? props.items.filter((i) => i.kind === props.kind) : props.items));
</script>

<template>
    <div class="grid grid-cols-2 gap-3" data-testid="cosmetics">
        <Panel v-for="item in shown" :key="item.slug" :data-testid="`cosmetic-${item.slug}`" class="min-w-0">
            <CosmeticPreview :item="item" :size="88" />
            <p class="mt-3 text-center font-display uppercase text-[10px] break-words">{{ item.name }}</p>
            <div class="mt-3"><CosmeticAction :item="item" /></div>
        </Panel>
    </div>
</template>
