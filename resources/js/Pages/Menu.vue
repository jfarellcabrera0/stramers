<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PlayerChip from '@/Components/Home/PlayerChip.vue';
import TutorialCard from '@/Components/Home/TutorialCard.vue';
import PlayDock from '@/Components/Home/PlayDock.vue';
import HomeLinks from '@/Components/Home/HomeLinks.vue';
import HomeBrand from '@/Components/Home/HomeBrand.vue';
import FeaturedStage from '@/Components/Home/FeaturedStage.vue';
import PacksView from '@/Components/Home/PacksView.vue';
import PackReveal from '@/Components/Shop/PackReveal.vue';
import { BASE_EXPANSION, EXPANSIONS, expansionOf, isUpcoming } from '@/data/expansions/index.js';

// Inicio (CAP20-F01) rehecho con la composición del diseño (v0.6/49): chip del jugador, logo, sobre destacado bajo el foco y JUGAR sobre la barra inferior.
const page = usePage();

const warning = computed(() => page.props.flash?.warning);
const currentMatch = computed(() => page.props.currentMatch);
const progress = computed(() => page.props.progress ?? { level: 1, into: 0, needed: 100, ratio: 0, max: false });

// Sobres regalados sin abrir (v0.6/17): con 0 no hay sobre destacado ni contador.
const unopened = computed(() => page.props.unopenedPacks?.count ?? 0);
const packs = computed(() => page.props.unopenedPacks?.packs ?? []);

// Sobres sin abrir agrupados por expansión, la más reciente primero: el primero es el destacado y el resto van en fila.
const groups = computed(() => {
    const byId = new Map();
    for (const pack of packs.value) {
        const expansion = expansionOf(pack.expansion);
        if (!byId.has(expansion.id)) byId.set(expansion.id, { expansion, pack, count: 0 });
        byId.get(expansion.id).count++;
    }
    return [...byId.values()].sort((a, b) => b.expansion.numero - a.expansion.numero);
});
const featured = computed(() => groups.value[0] ?? null);
const others = computed(() => groups.value.slice(1));
// Solo se anuncia una expansión con cartas en el catálogo (v0.6/55); sin dato del servidor, la base.
const catalogIds = computed(() => page.props.catalogExpansions ?? [BASE_EXPANSION.id]);
const latest = computed(() => EXPANSIONS.filter((e) => !isUpcoming(e) && catalogIds.value.includes(e.id)).sort((a, b) => b.numero - a.numero)[0] ?? BASE_EXPANSION);

const view = ref('home'); // 'home' | 'packs'
const opening = ref(false);
const result = ref(null);
const error = ref('');

const refresh = () => router.reload({ only: ['coins', 'unopenedPacks'], preserveScroll: true });

// Abrir uno sin cobrar (ruta de v0.6/17) y revelarlo con la apertura de v0.6/05.
const openPack = async (pack) => {
    if (!pack || opening.value) return;
    opening.value = true;
    error.value = '';
    try {
        const { data } = await window.axios.post(route('packs.open', pack.id));
        result.value = { id: Date.now(), packId: pack.id, pack: pack.name, cards: data.cards, balance: data.balance };
    } catch (e) {
        result.value = null;
        error.value = e.response?.data?.error === 'empty_pool' ? 'Ahora mismo no hay cartas para este sobre.' : 'No se ha podido abrir el sobre.';
        refresh();
    } finally {
        opening.value = false;
    }
};

// Tras abrir uno, los que quedan sin abrir (v0.6/28): «ABRIR OTRO SOBRE (te quedan n)» y «A LA COLECCIÓN».
const remaining = computed(() => (result.value ? Math.max(0, unopened.value - 1) : 0));
const openAnother = () => {
    const next = packs.value.find((p) => p.id !== result.value?.packId);
    result.value = null;
    refresh();
    if (next) openPack(next);
};
const toCollection = () => router.visit(route('collection.index'));

const closeReveal = () => {
    result.value = null;
    refresh();
};
</script>

<template>
    <AppShell title="Inicio" city :topbar="false">
        <PackReveal v-if="result" :key="result.id" :pack="result.pack" :cards="result.cards" :balance="result.balance" :can-open-another="remaining > 0" :remaining="remaining" @again="openAnother" @collection="toCollection" @close="closeReveal" />

        <Panel v-if="error" class="mb-3" data-testid="error">
            <p class="text-live">{{ error }}</p>
        </Panel>

        <PacksView v-if="view === 'packs'" :packs="packs" :busy="opening || result !== null" @open="openPack" @back="view = 'home'" />

        <div v-else class="grid min-w-0 gap-3 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:gap-x-8" data-testid="home-layout">
            <PlayerChip :nick="page.props.auth.user.nick" :coins="page.props.coins" :record="page.props.record" :progress="progress" :unread="page.props.notifications?.unread ?? 0" />

            <HomeBrand class="min-w-0 lg:col-start-1" />

            <FeaturedStage :featured="featured" :latest="latest" :others="others" :disabled="opening || result !== null" @open="openPack" />

            <Panel v-if="warning" class="lg:col-start-1" data-testid="warning">
                <p class="text-live">{{ warning }}</p>
            </Panel>

            <!-- Solo a quien no ha completado ni saltado el tutorial (CAP22-F01-AC01). -->
            <TutorialCard v-if="page.props.tutorialOffer" class="lg:col-start-1" :start-href="route('tutorial.store')" :skip-href="route('tutorial.skip')" />

            <!-- En móvil JUGAR queda pegado justo sobre la barra de 5 pestañas (tercio inferior); el sobre se reduce para que no lo tape. En escritorio, bajo el logo. -->
            <div class="sticky bottom-[calc(64px+env(safe-area-inset-bottom))] z-10 bg-ink/90 lg:static lg:col-start-1 lg:bg-transparent" data-testid="play-dock">
                <PlayDock
                    :selected-deck="page.props.selectedDeck"
                    :current-match="currentMatch"
                    :suggested-difficulty="page.props.suggestedDifficulty ?? 'normal'"
                    :play-href="route('match.store')"
                    :continue-href="currentMatch ? route('match.show', currentMatch) : null"
                    :friends-href="route('friends.index')"
                    :decks-href="route('decks.index')"
                />
            </div>

            <HomeLinks
                class="lg:col-start-1"
                :unopened="unopened"
                :collection-href="route('collection.index')"
                :decks-href="route('decks.index')"
                :settings-href="route('settings.index')"
                @packs="view = 'packs'"
            />
        </div>
    </AppShell>
</template>
