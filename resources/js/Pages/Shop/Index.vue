<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Chip from '@/Components/Pixel/Chip.vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import FeaturedCosmetic from '@/Components/Shop/FeaturedCosmetic.vue';
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import CosmeticGrid from '@/Components/Shop/CosmeticGrid.vue';
import PackReveal from '@/Components/Shop/PackReveal.vue';
import { EXPANSIONS } from '@/data/expansions/index.js';
import { RARITY_LABEL } from '@/Components/Card/labels.js';
import { sound } from '@/Game/ui/sound.js';

const props = defineProps({
    packs: Array,
    cosmetics: { type: Array, default: () => [] },
    coins: Number,
    // Fin de la promoción del destacado (ISO). Sin fecha no hay reloj (v0.6/51).
    featuredEndsAt: { type: String, default: null },
});

const TABS = [
    { key: 'featured', label: 'Destacado' },
    { key: 'card_back', label: 'Reversos' },
    { key: 'frame', label: 'Marcos' },
    { key: 'avatar', label: 'Avatares' },
    { key: 'packs', label: 'Sobres' },
];
const tab = ref('featured');
// El destacado es el reverso más reciente del catálogo (el último de los reversos).
// El destacado es el reverso de la expansión más reciente (la marcada como nueva); si no hay, el último reverso a la venta.
const featured = computed(() => {
    const backs = props.cosmetics.filter((i) => i.kind === 'card_back');
    const fresh = EXPANSIONS.find((e) => e.nueva);
    return (fresh && backs.find((i) => i.slug.includes(fresh.id))) ?? backs.filter((i) => i.price).at(-1) ?? backs.at(-1) ?? null;
});

// Resultado de la última compra: se revela carta a carta (v0.1/12).
const opening = ref(false);
const result = ref(null);
const error = ref('');

const ERRORS = {
    insufficient_coins: 'No tienes monedas suficientes.',
    empty_pool: 'Ahora mismo no hay cartas para este sobre.',
};

const refresh = () => router.reload({ only: ['coins', 'packs'], preserveScroll: true });

const buy = async (pack) => {
    opening.value = true;
    error.value = '';
    try {
        const { data } = await window.axios.post(route('shop.packs.open', pack.type));
        // El saldo de la cabecera se actualiza al terminar el revelado, para no adelantar el resultado.
        sound.play('bit'); // gasta monedas
        result.value = { id: Date.now(), type: pack.type, price: pack.price, pack: pack.name, cards: data.cards, balance: data.balance };
    } catch (e) {
        result.value = null;
        error.value = ERRORS[e.response?.data?.error] ?? 'No se ha podido abrir el sobre. No se ha cobrado nada.';
        refresh();
    } finally {
        opening.value = false;
    }
};

// «ABRIR OTRO SOBRE»: solo si el saldo da para otro del mismo tipo (el servidor lo vuelve a comprobar al comprar).
const again = () => {
    const pack = props.packs.find((p) => p.type === result.value?.type);
    closeReveal();
    if (pack) buy(pack);
};

const closeReveal = () => {
    result.value = null;
    refresh();
};

const page = usePage();
</script>

<template>
    <AppShell title="Tienda" city>
        <header class="mb-4 flex items-center justify-between gap-2">
            <h1 class="font-display uppercase text-[14px]">Tienda</h1>
            <Chip class="!text-coin" data-testid="coins"><PixelIcon name="coins" :size="16" />{{ coins }}</Chip>
        </header>

        <div class="mb-4 flex flex-wrap gap-1" role="tablist" data-testid="tabs">
            <div v-for="t in TABS" :key="t.key" class="shrink-0">
                <PixelButton :primary="tab === t.key" role="tab" :aria-selected="tab === t.key" :data-testid="`tab-${t.key}`" @click="tab = t.key">{{ t.label }}</PixelButton>
            </div>
        </div>

        <Panel v-if="page.props.errors?.cosmetic" class="mb-4" data-testid="cosmetic-error">
            <p class="text-live">{{ page.props.errors.cosmetic }}</p>
        </Panel>

        <Panel v-if="error" class="mb-4" data-testid="error">
            <p class="text-live">{{ error }}</p>
        </Panel>

        <PackReveal
            v-if="result"
            :key="result.id"
            :pack="result.pack"
            :cards="result.cards"
            :balance="result.balance"
            :can-open-another="result.balance >= result.price"
            :remaining="Math.floor(result.balance / result.price)"
            @collection="router.visit(route('collection.index'))"
            @close="closeReveal"
            @again="again"
        />

        <div v-if="tab === 'packs'" class="grid grid-cols-2 gap-3">
            <Panel v-for="pack in packs" :key="pack.type" :data-testid="`pack-${pack.type}`">
                <div class="flex flex-col items-start gap-2">
                    <h2 class="font-display uppercase text-[10px]">Sobre {{ pack.name }}</h2>
                    <Chip class="!text-coin" data-testid="price"><PixelIcon name="coins" :size="16" />{{ pack.price }} monedas</Chip>
                </div>
                <div class="mt-3 mx-auto h-[172px] w-[120px]">
                    <div class="w-[240px] origin-top-left scale-50" data-testid="pack-scale"><PackSleeve :rarity="pack.rarities[pack.rarities.length - 1]" /></div>
                </div>
                <p class="mt-2 text-muted">5 cartas. Pueden salir:</p>
                <p class="mt-1 flex flex-wrap gap-2">
                    <Chip v-for="rarity in pack.rarities" :key="rarity">{{ RARITY_LABEL[rarity] }}</Chip>
                </p>
                <div class="mt-3">
                    <PixelButton
                        :disabled="pack.missing > 0 || opening || result !== null"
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

        <template v-else-if="tab === 'featured'">
            <FeaturedCosmetic v-if="featured" :item="featured" :ends-at="featuredEndsAt" />
        </template>
        <CosmeticGrid v-else :items="cosmetics" :kind="tab" />

        <p class="mt-4 text-muted" data-testid="cosmetic-notice">Todo es cosmético. Las expansiones siguen siendo gratis y nada da ventaja en partida.</p>
    </AppShell>
</template>
