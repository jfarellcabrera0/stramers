<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// Hub de la pestaña (v0.6/22, CAP20-F02-AC03). «Tutorial» (repetir, siempre una partida nueva) es un POST a `tutorial.store` (GAP-071, GAP-082);
const page = usePage();

const entries = computed(() => {
    const has = route().has('tutorial.store');

    return [
        { key: 'missions', label: 'Misiones', href: route('missions.index') },
        { key: 'achievements', label: 'Logros', href: route('achievements.index') },
        { key: 'my-profile', label: 'Mi perfil', href: route('players.show', page.props.auth.user.nick) },
        { key: 'account', label: 'Cuenta', href: route('profile.show') },
        { key: 'settings', label: 'Ajustes', href: route('settings.index') },
        has && { key: 'tutorial', label: 'Tutorial', href: route('tutorial.store'), method: 'post' },
        page.props.auth.user.is_admin && { key: 'admin-cards', label: 'Administrar cartas', href: route('admin.cards.index') },
    ].filter(Boolean);
});
</script>

<template>
    <AppShell title="Mi perfil">
        <nav class="grid gap-3" aria-label="Mi perfil">
            <PixelButton v-for="entry in entries" :key="entry.key" :href="entry.href" :method="entry.method" :data-testid="`more-${entry.key}`">{{ entry.label }}</PixelButton>
            <PixelButton :href="route('logout')" method="post" data-testid="more-logout">Cerrar sesión</PixelButton>
        </nav>
    </AppShell>
</template>
