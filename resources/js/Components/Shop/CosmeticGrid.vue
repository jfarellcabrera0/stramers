<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Cosméticos de la tienda (v0.6/46, GAP-095): reversos, marcos y avatares. No dan ventaja en partida.
const props = defineProps({
    items: { type: Array, required: true },
});

const TABS = [
    { key: 'all', label: 'Todo' },
    { key: 'card_back', label: 'Reversos' },
    { key: 'frame', label: 'Marcos' },
    { key: 'avatar', label: 'Avatares' },
];
const tab = ref('all');
const shown = computed(() => (tab.value === 'all' ? props.items : props.items.filter((i) => i.kind === tab.value)));
const equipped = computed(() => props.items.filter((i) => i.state === 'equipped'));

const act = (item, action) => router.post(route(`shop.cosmetics.${action}`, item.slug), {}, { preserveScroll: true });
</script>

<template>
    <section class="mb-4" data-testid="cosmetics">
        <h2 class="font-display uppercase text-[11px] mb-2">Cosméticos</h2>
        <div class="mb-3 flex flex-wrap gap-2" role="tablist">
            <PixelButton v-for="t in TABS" :key="t.key" :primary="tab === t.key" role="tab" :aria-selected="tab === t.key" :data-testid="`tab-${t.key}`" @click="tab = t.key">{{ t.label }}</PixelButton>
        </div>

        <Panel v-if="equipped.length" class="mb-3" data-testid="equipped">
            <p class="text-muted">Tu equipo: {{ equipped.map((i) => i.name).join(', ') }}. Se ve en tu perfil.</p>
        </Panel>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            <Panel v-for="item in shown" :key="item.slug" :data-testid="`cosmetic-${item.slug}`">
                <p class="font-display uppercase text-[10px]">{{ item.name }}</p>
                <div class="mt-3">
                    <PixelButton v-if="item.state === 'equipped'" disabled data-testid="state">Equipado</PixelButton>
                    <PixelButton v-else-if="item.state === 'owned'" data-testid="equip" @click="act(item, 'equip')">{{ item.price ? 'Equipar' : 'Equipar (desbloqueado)' }}</PixelButton>
                    <p v-else-if="item.state === 'locked'" class="text-muted" data-testid="state">Nivel {{ item.unlockLevel }}</p>
                    <PixelButton v-else-if="item.state === 'too_expensive'" disabled data-testid="state"><PixelIcon name="coins" :size="16" />{{ item.price }}</PixelButton>
                    <PixelButton v-else primary data-testid="buy" @click="act(item, 'buy')"><PixelIcon name="coins" :size="16" />{{ item.price }}</PixelButton>
                </div>
            </Panel>
        </div>
        <p class="mt-3 text-muted">Todo es cosmético: nada da ventaja en partida.</p>
    </section>
</template>
