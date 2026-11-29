<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    cards: Array,
});
</script>

<template>
    <Head title="Catálogo" />

    <main class="mx-auto max-w-2xl p-4">
        <h1 class="mb-4 text-2xl font-bold">Catálogo</h1>
        <ul class="space-y-1">
            <li v-for="card in cards" :key="card.slug">{{ card.name }}</li>
        </ul>
    </main>
</template>
