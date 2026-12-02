<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// «Más» mínima: los enlaces que hoy cuelgan del menú y no son pestaña (CAP20-F02-AC03 la completa después).
const page = usePage();

const entries = computed(() =>
    [
        { key: 'achievements', label: 'Logros', href: route('achievements.index') },
        { key: 'my-profile', label: 'Mi perfil', href: route('players.show', page.props.auth.user.nick) },
        { key: 'account', label: 'Cuenta', href: route('profile.show') },
        { key: 'admin-cards', label: 'Administrar cartas', href: route('admin.cards.index'), adminOnly: true },
    ].filter((e) => !e.adminOnly || page.props.auth.user.is_admin),
);
</script>

<template>
    <AppShell title="Más">
        <nav class="grid gap-3" aria-label="Más">
            <PixelButton v-for="entry in entries" :key="entry.key" :href="entry.href" :data-testid="`more-${entry.key}`">{{ entry.label }}</PixelButton>
            <PixelButton :href="route('logout')" method="post" data-testid="more-logout">Cerrar sesión</PixelButton>
        </nav>
    </AppShell>
</template>
