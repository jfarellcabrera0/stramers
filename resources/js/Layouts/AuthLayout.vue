<script setup>
// Layout retro de las pantallas de cuenta (docs/design/estilo.md): fondo oscuro,
// logotipo de píxel y un único panel centrado, pensado primero para móvil.
</script>

<template>
    <div class="game-root flex flex-col items-center justify-center overflow-x-hidden">
        <div class="w-full max-w-md px-3 py-6 sm:px-4">
            <div class="mb-4 flex justify-center">
                <slot name="logo" />
            </div>

            <slot />
        </div>
    </div>
</template>
