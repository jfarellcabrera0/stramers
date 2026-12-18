<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PlayerSummary from '@/Components/Home/PlayerSummary.vue';
import TutorialCard from '@/Components/Home/TutorialCard.vue';
import PlayCard from '@/Components/Home/PlayCard.vue';
import HomeLinks from '@/Components/Home/HomeLinks.vue';
import HomeHeader from '@/Components/Home/HomeHeader.vue';
import FeaturedPack from '@/Components/Home/FeaturedPack.vue';
import PacksView from '@/Components/Home/PacksView.vue';
import PackReveal from '@/Components/Shop/PackReveal.vue';

// Inicio (CAP20-F01) con el diseño nuevo (v0.6/07, GAP-090): marca, JUGAR grande sobre la barra inferior, accesos y el sobre sin abrir a la vista.
const page = usePage();

const warning = computed(() => page.props.flash?.warning);
const currentMatch = computed(() => page.props.currentMatch);
const progress = computed(() => page.props.progress ?? { level: 1, into: 0, needed: 100, ratio: 0, max: false });

// Sobres regalados sin abrir (v0.6/17): con 0 no hay sobre destacado ni contador.
const unopened = computed(() => page.props.unopenedPacks?.count ?? 0);
const packs = computed(() => page.props.unopenedPacks?.packs ?? []);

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
    <AppShell title="Inicio" city>
        <PackReveal v-if="result" :key="result.id" :pack="result.pack" :cards="result.cards" :balance="result.balance" :can-open-another="remaining > 0" :remaining="remaining" @again="openAnother" @collection="toCollection" @close="closeReveal" />

        <Panel v-if="error" class="mb-3" data-testid="error">
            <p class="text-live">{{ error }}</p>
        </Panel>

        <PacksView v-if="view === 'packs'" :packs="packs" :busy="opening || result !== null" @open="openPack" @back="view = 'home'" />

        <template v-else>
            <div class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]" data-testid="home-layout">
                <div class="grid min-w-0 content-start gap-3 lg:order-1">
                    <HomeHeader :nick="page.props.auth.user.nick" />

                    <PlayerSummary :nick="page.props.auth.user.nick" :coins="page.props.coins" :selected-deck="page.props.selectedDeck" :record="page.props.record" :progress="progress" />

                    <Panel v-if="warning" data-testid="warning">
                        <p class="text-live">{{ warning }}</p>
                    </Panel>

                    <!-- Solo a quien no ha completado ni saltado el tutorial (CAP22-F01-AC01). -->
                    <TutorialCard v-if="page.props.tutorialOffer" :start-href="route('tutorial.store')" :skip-href="route('tutorial.skip')" />

                    <HomeLinks
                        :unopened="unopened"
                        :collection-href="route('collection.index')"
                        :decks-href="route('decks.index')"
                        :settings-href="route('settings.index')"
                        @packs="view = 'packs'"
                    />
                </div>

                <!-- En escritorio los sobres quedan a la derecha de la lista de secciones (v0.6/25). -->
                <div v-if="packs.length" class="min-w-0 lg:order-2 lg:self-center">
                    <FeaturedPack :pack="packs[0]" :count="unopened" :disabled="opening || result !== null" @open="openPack" />
                </div>
            </div>

            <!-- En móvil JUGAR queda pegado justo sobre la barra de 5 pestañas (tercio inferior). -->
            <div class="sticky mt-4 bottom-[calc(64px+env(safe-area-inset-bottom))] z-10 bg-ink lg:static lg:bg-transparent" data-testid="play-dock">
                <PlayCard
                    :has-deck="!!page.props.selectedDeck"
                    :current-match="currentMatch"
                    :suggested-difficulty="page.props.suggestedDifficulty ?? 'normal'"
                    :play-href="route('match.store')"
                    :continue-href="currentMatch ? route('match.show', currentMatch) : null"
                    :friends-href="route('friends.index')"
                />
            </div>
        </template>
    </AppShell>
</template>
