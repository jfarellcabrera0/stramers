<script setup>
import { Head } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    // El servidor aún los envía; la bienvenida retro no los muestra.
    laravelVersion: String,
    phpVersion: String,
});
</script>

<template>
    <Head title="Bienvenida" />

    <AuthLayout>
        <template #logo>
            <span class="font-display text-[24px] text-text" style="text-shadow: 3px 3px 0 var(--live)">Stramers</span>
        </template>

        <Panel>
            <p class="text-center font-body text-[22px] text-text">
                Colecciona streamers, youtubers y memes, monta tu mazo y llena tu directo de viewers.
            </p>

            <div v-if="canLogin" class="mt-4 flex flex-col gap-3">
                <PixelButton v-if="$page.props.auth.user" :href="route('menu')" primary>Ir al menú</PixelButton>

                <template v-else>
                    <PixelButton :href="route('login')" primary>Entrar</PixelButton>
                    <PixelButton v-if="canRegister" :href="route('register')">Registrarme</PixelButton>
                </template>
            </div>
        </Panel>
    </AuthLayout>
</template>
