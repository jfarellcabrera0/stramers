<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PlayerSummary from '@/Components/Home/PlayerSummary.vue';
import TutorialCard from '@/Components/Home/TutorialCard.vue';
import PlayCard from '@/Components/Home/PlayCard.vue';

// Inicio (CAP20-F01): resumen del jugador y tarjeta «Jugar», con el ofrecimiento del tutorial encima. El resto de accesos viven en la barra inferior y en «Más» (GAP-068).
const page = usePage();

const warning = computed(() => page.props.flash?.warning);
const currentMatch = computed(() => page.props.currentMatch);
const progress = computed(() => page.props.progress ?? { level: 1, into: 0, needed: 100, ratio: 0, max: false });
</script>

<template>
    <AppShell title="Inicio">
        <PlayerSummary class="mb-3" :nick="page.props.auth.user.nick" :coins="page.props.coins" :selected-deck="page.props.selectedDeck" :record="page.props.record" :progress="progress" />

        <Panel v-if="warning" class="mb-3" data-testid="warning">
            <p class="text-live">{{ warning }}</p>
        </Panel>

        <!-- Solo a quien no ha completado ni saltado el tutorial (CAP22-F01-AC01). -->
        <TutorialCard v-if="page.props.tutorialOffer" class="mb-3" :start-href="route('tutorial.store')" :skip-href="route('tutorial.skip')" />

        <PlayCard
            :has-deck="!!page.props.selectedDeck"
            :current-match="currentMatch"
            :suggested-difficulty="page.props.suggestedDifficulty ?? 'normal'"
            :play-href="route('match.store')"
            :continue-href="currentMatch ? route('match.show', currentMatch) : null"
            :friends-href="route('friends.index')"
        />
    </AppShell>
</template>
