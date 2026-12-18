<script setup>
import { router } from '@inertiajs/vue3';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Botón de un cosmético con sus cuatro estados (v0.6/51): precio, COMPRADO, EQUIPADO y bloqueado por nivel.
// El botón dice lo que pasará al pulsarlo.
const props = defineProps({ item: { type: Object, required: true } });

const act = (action) => router.post(route(`shop.cosmetics.${action}`, props.item.slug), {}, { preserveScroll: true });
</script>

<template>
    <div class="flex flex-col gap-2">
        <span v-if="item.state === 'owned' && item.price" class="font-display text-[10px] uppercase text-action" data-testid="badge">COMPRADO</span>
        <span v-else-if="item.state === 'owned'" class="font-display text-[10px] uppercase text-action" data-testid="badge">DESBLOQUEADO</span>
        <PixelButton v-if="item.state === 'equipped'" disabled data-testid="state">EQUIPADO</PixelButton>
        <PixelButton v-else-if="item.state === 'owned'" data-testid="equip" @click="act('equip')">Equipar</PixelButton>
        <PixelButton v-else-if="item.state === 'locked'" disabled data-testid="state">Nivel {{ item.unlockLevel }}</PixelButton>
        <PixelButton v-else-if="item.state === 'too_expensive'" disabled data-testid="state"><PixelIcon name="coins" :size="16" />{{ item.price }}</PixelButton>
        <PixelButton v-else primary data-testid="buy" @click="act('buy')"><span class="flex items-center gap-2">Comprar <PixelIcon name="coins" :size="16" />{{ item.price }}</span></PixelButton>
    </div>
</template>
