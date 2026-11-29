<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import GameLayout from '@/Layouts/GameLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import { RARITY_LABEL } from '@/Components/Card/labels.js';

defineProps({
    packs: Array,
    coins: Number,
});

// Resultado provisional de la última compra; el revelado animado llega en v0.1/12.
const opening = ref(false);
const result = ref(null);
const error = ref('');

const ERRORS = {
    insufficient_coins: 'No tienes monedas suficientes.',
    empty_pool: 'Ahora mismo no hay cartas para este sobre.',
};

const buy = async (pack) => {
    opening.value = true;
    error.value = '';
    try {
        const { data } = await window.axios.post(route('shop.packs.open', pack.type));
        result.value = { pack: pack.name, cards: data.cards, balance: data.balance };
    } catch (e) {
        result.value = null;
        error.value = ERRORS[e.response?.data?.error] ?? 'No se ha podido abrir el sobre. No se ha cobrado nada.';
    } finally {
        opening.value = false;
        // Saldo y botones al día, también tras un rechazo por saldo.
        router.reload({ only: ['coins', 'packs'], preserveScroll: true });
    }
};
</script>

<template>
    <GameLayout title="Tienda">
        <Panel class="mb-4">
            <h1 class="font-display text-[12px]">Tienda</h1>
            <p class="mt-2">
                <Chip class="!text-coin" data-testid="coins">Monedas: {{ coins }}</Chip>
            </p>
        </Panel>

        <Panel v-if="error" class="mb-4" data-testid="error">
            <p class="text-live">{{ error }}</p>
        </Panel>

        <Panel v-if="result" class="mb-4" data-testid="result">
            <h2 class="font-display text-[11px]">Sobre {{ result.pack }}</h2>
            <ul class="mt-2 space-y-1">
                <li v-for="(item, i) in result.cards" :key="i" data-testid="drawn">
                    {{ item.name }} ({{ RARITY_LABEL[item.rarity] }}):
                    <span v-if="item.isNew" class="text-ok">Nueva</span>
                    <span v-else class="text-coin">Repetida: +{{ item.coins }} monedas</span>
                </li>
            </ul>
            <p class="mt-2 text-muted">Saldo: <span data-testid="balance">{{ result.balance }}</span> monedas</p>
        </Panel>

        <div class="grid gap-4">
            <Panel v-for="pack in packs" :key="pack.type" :data-testid="`pack-${pack.type}`">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-[11px]">Sobre {{ pack.name }}</h2>
                    <Chip class="!text-coin" data-testid="price">{{ pack.price }} monedas</Chip>
                </div>
                <p class="mt-2 text-muted">5 cartas. Pueden salir:</p>
                <p class="mt-1 flex flex-wrap gap-2">
                    <Chip v-for="rarity in pack.rarities" :key="rarity">{{ RARITY_LABEL[rarity] }}</Chip>
                </p>
                <div class="mt-3">
                    <PixelButton
                        :disabled="pack.missing > 0 || opening"
                        :primary="pack.missing === 0"
                        data-testid="buy"
                        @click="buy(pack)"
                    >
                        <template v-if="pack.missing > 0">Te faltan {{ pack.missing }} monedas</template>
                        <template v-else>Comprar</template>
                    </PixelButton>
                </div>
            </Panel>
        </div>

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>
    </GameLayout>
</template>
