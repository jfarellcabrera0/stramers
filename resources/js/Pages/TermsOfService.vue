<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';

defineProps({
    terms: String,
});
</script>

<template>
    <Head title="Términos del servicio" />

    <div class="game-root">
        <div class="pt-4 bg-ink">
            <div class="min-h-screen flex flex-col items-center px-3 pb-6 pt-6 sm:pt-0">
                <div>
                    <AuthenticationCardLogo />
                </div>

                <div class="w-full sm:max-w-2xl mt-6 p-4 border-[3px] border-line bg-panel shadow-pixel-lg overflow-hidden prose prose-invert font-body text-[19px] break-words" v-html="terms" />
            </div>
        </div>
    </div>
</template>
