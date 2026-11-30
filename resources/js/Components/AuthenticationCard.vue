<script setup>
import AuthLayout from '@/Layouts/AuthLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
</script>

<template>
    <AuthLayout>
        <template #logo>
            <slot name="logo" />
        </template>

        <Panel>
            <slot />
        </Panel>
    </AuthLayout>
</template>
