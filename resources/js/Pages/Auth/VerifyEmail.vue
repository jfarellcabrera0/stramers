<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    status: String,
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="Verificar correo" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="mb-4 font-body text-[19px] text-muted">
            Antes de continuar, verifica tu correo electrónico con el enlace que te acabamos de enviar. Si no lo has recibido, te enviamos otro.
        </div>

        <div v-if="verificationLinkSent" class="mb-4 font-body text-[19px] text-ok">
            Hemos enviado un nuevo enlace de verificación al correo electrónico de tu perfil.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between">
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Reenviar correo
                </PrimaryButton>

                <div>
                    <Link
                        :href="route('profile.show')"
                        class="inline-flex min-h-[44px] items-center font-body text-[19px] underline text-muted hover:text-text focus:outline-none focus-visible:text-text"
                    >
                        Editar perfil</Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex min-h-[44px] items-center font-body text-[19px] underline text-muted hover:text-text focus:outline-none focus-visible:text-text ms-2"
                    >
                        Cerrar sesión
                    </Link>
                </div>
            </div>
        </form>
    </AuthenticationCard>
</template>
