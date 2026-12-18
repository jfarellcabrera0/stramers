<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NightSky from '@/Components/Pixel/NightSky.vue';
import InvitationNotice from '@/Components/Invitations/InvitationNotice.vue';
import SideBar from '@/Components/Nav/SideBar.vue';
import TabBar from '@/Components/Nav/TabBar.vue';
import TopBar from '@/Components/Nav/TopBar.vue';

// Layout de todas las pantallas del juego salvo la partida (CAP20-F02-AC01, CAP20-F03-AC01):
// cabecera fija (título, monedas y campana), contenido y barra inferior fija; desde 1024 px la barra inferior pasa a barra lateral (v0.6/23).
defineProps({
    title: { type: String, default: '' },
    // URL a la que vuelve «Atrás»; solo las pantallas de segundo nivel la declaran.
    back: { type: String, default: null },
    // Muestra la silueta de la ciudad (Inicio y Sobres); el resto solo lleva el cielo con estrellas (v0.6/50).
    city: { type: Boolean, default: false },
    // Inicio no lleva la barra superior: su chip del jugador trae las monedas, el nivel y la campana (v0.6/49).
    topbar: { type: Boolean, default: true },
});

const page = usePage();
const coins = computed(() => page.props.coins ?? 0);
const currentMatch = computed(() => page.props.currentMatch ?? null);
const difficulty = computed(() => page.props.suggestedDifficulty ?? null);
const unread = computed(() => page.props.notifications?.unread ?? 0);
</script>

<template>
    <div class="game-root">
        <Head :title="title" />
        <NightSky :city="city" />
        <InvitationNotice />
        <SideBar :url="page.url" :coins="coins" :current-match="currentMatch" :difficulty="difficulty" />
        <TopBar v-if="topbar" class="lg:left-60" :title="title" :back="back" :coins="coins" :unread="unread" />

        <div :class="['relative z-10 mx-auto w-full max-w-xl px-3 pb-[calc(88px+env(safe-area-inset-bottom))] sm:px-4 lg:ml-60 lg:w-auto lg:max-w-none lg:pb-8 lg:pl-6 lg:pr-6', topbar ? 'pt-[calc(72px+env(safe-area-inset-top))]' : 'pt-[calc(12px+env(safe-area-inset-top))]']" data-testid="content-area">
            <main>
                <slot />
            </main>
        </div>

        <TabBar class="lg:hidden" :url="page.url" />
    </div>
</template>
