<script setup>
import { Head } from '@inertiajs/vue3';
import InvitationNotice from '@/Components/Invitations/InvitationNotice.vue';

defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="game-root">
        <Head :title="title" />
        <InvitationNotice />

        <div class="mx-auto w-full max-w-xl px-3 py-4 sm:px-4">
            <header class="mb-4 flex items-center justify-between">
                <span class="font-display text-[20px]" style="text-shadow: 3px 3px 0 var(--live)">Stramers</span>
            </header>

            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
