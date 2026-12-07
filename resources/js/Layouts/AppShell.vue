<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import InvitationNotice from '@/Components/Invitations/InvitationNotice.vue';
import TabBar from '@/Components/Nav/TabBar.vue';
import TopBar from '@/Components/Nav/TopBar.vue';

// Layout de todas las pantallas del juego salvo la partida (CAP20-F02-AC01, CAP20-F03-AC01):
// cabecera fija (título, monedas y campana), contenido y barra inferior fija.
defineProps({
    title: { type: String, default: '' },
    // URL a la que vuelve «Atrás»; solo las pantallas de segundo nivel la declaran.
    back: { type: String, default: null },
});

const page = usePage();
const coins = computed(() => page.props.coins ?? 0);
const unread = computed(() => page.props.notifications?.unread ?? 0);
</script>

<template>
    <div class="game-root">
        <Head :title="title" />
        <InvitationNotice />
        <TopBar :title="title" :back="back" :coins="coins" :unread="unread" />

        <div class="mx-auto w-full max-w-xl px-3 sm:px-4" style="padding-top: calc(72px + env(safe-area-inset-top)); padding-bottom: calc(88px + env(safe-area-inset-bottom))">
            <main>
                <slot />
            </main>
        </div>

        <TabBar :url="page.url" />
    </div>
</template>
