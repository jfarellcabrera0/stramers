<script setup>
import PackSleeve from '@/Components/Shop/PackSleeve.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { PACK_RARITY } from './packs.js';

// Escenario del sobre destacado (v0.6/49): el sobre bajo un foco de luz con NUEVO y ×N; en escritorio, la ficha de la
// expansión con ABRIR AHORA y los demás sobres en fila. El sobre es un botón: se toca y se abre (apertura de v0.6/05).
// Sin sobres sin abrir (`featured` nulo) se ve el de la última expansión, sin acción.
defineProps({
    featured: { type: Object, default: null }, // { expansion, pack, count }
    latest: { type: Object, required: true }, // última expansión, para el caso sin sobres
    others: { type: Array, default: () => [] }, // [{ expansion, pack, count }]
    disabled: { type: Boolean, default: false },
});
defineEmits(['open']);
</script>

<template>
    <div class="relative isolate grid min-w-0 content-start justify-items-center gap-3 py-2 lg:col-start-2 lg:row-span-6 lg:row-start-2 lg:justify-items-stretch" data-testid="featured-spotlight">
        <div class="grid min-w-0 gap-4 lg:grid-cols-[auto_minmax(0,1fr)] lg:items-start">
            <div class="relative mx-auto grid justify-items-center pb-4">
                <!-- Foco de luz: trapecio magenta bajo el sobre. «neon» es una variable CSS: Tailwind no genera from-neon/40, así que el degradado va escrito con color-mix. -->
                <div class="pointer-events-none absolute inset-x-[-10%] bottom-0 top-1/3 -z-10 bg-[linear-gradient(to_bottom,color-mix(in_srgb,var(--neon)_45%,transparent),color-mix(in_srgb,var(--neon)_85%,transparent))] [clip-path:polygon(35%_0,65%_0,100%_100%,0_100%)]" aria-hidden="true" data-testid="featured-light" />
                <div v-if="featured" class="relative">
                    <button
                        type="button"
                        :disabled="disabled"
                        :aria-label="`Abrir sobre ${featured.expansion.nombre}`"
                        class="block max-w-full disabled:opacity-60"
                        data-testid="featured-pack"
                        @click="$emit('open', featured.pack)"
                    >
                        <!-- En móvil el sobre se ve al 70 % para que quepan el chip, el logo, el sobre y JUGAR sin desplazar. -->
                        <span class="block h-[241px] w-[168px] lg:h-auto lg:w-auto" data-testid="featured-pack-frame">
                            <span class="block w-[240px] origin-top-left scale-[0.7] lg:scale-100">
                                <PackSleeve :expansion="featured.expansion" :rarity="PACK_RARITY[featured.pack.type]" :is-new="!!featured.expansion.nueva" />
                            </span>
                        </span>
                    </button>
                    <span class="pointer-events-none absolute -top-2 right-0 border-2 border-text bg-ink px-2 py-1 font-display text-[10px] text-text" data-testid="featured-count">×{{ featured.count }}</span>
                </div>
                <div v-else data-testid="featured-idle">
                    <span class="block h-[241px] w-[168px] lg:h-auto lg:w-auto">
                        <span class="block w-[240px] origin-top-left scale-[0.7] lg:scale-100"><PackSleeve :expansion="latest" /></span>
                    </span>
                </div>
                <p v-if="featured" class="mt-3 bg-ink/70 px-2 text-center text-[18px] text-text lg:hidden">Toca el sobre para abrirlo</p>
                <p v-else class="relative mt-3 border-2 border-line bg-ink px-2 text-center text-[18px] text-text" data-testid="featured-none">No tienes sobres sin abrir.</p>
            </div>

            <div class="border-[3px] border-neon bg-panel/90 p-4 shadow-pixel" data-testid="featured-card">
                <template v-if="featured">
                    <p class="font-display text-[10px] uppercase text-live-text" data-testid="featured-kicker">Expansión {{ String(featured.expansion.numero).padStart(2, '0') }} · gratis</p>
                    <h2 class="mt-2 font-display text-[18px] uppercase">{{ featured.expansion.nombre }}</h2>
                    <p class="mt-2 text-muted">Tienes {{ featured.count }} {{ featured.count === 1 ? 'sobre' : 'sobres' }} de esta expansión sin abrir.</p>
                    <PixelButton primary :disabled="disabled" class="mt-3" data-testid="featured-open" @click="$emit('open', featured.pack)">ABRIR AHORA</PixelButton>
                </template>
                <template v-else>
                    <p class="font-display text-[10px] uppercase text-live-text" data-testid="featured-kicker">Expansión {{ String(latest.numero).padStart(2, '0') }} · gratis</p>
                    <h2 class="mt-2 font-display text-[18px] uppercase">{{ latest.nombre }}</h2>
                    <p class="mt-2 text-muted" data-testid="featured-announcement">Es la expansión más reciente. Llega gratis a tu cuenta.</p>
                </template>
            </div>
        </div>

        <ul v-if="others.length" class="flex flex-wrap justify-center gap-4" data-testid="other-packs">
            <li v-for="o in others" :key="o.expansion.id">
                <button type="button" :disabled="disabled" :aria-label="`Abrir sobre ${o.expansion.nombre}`" class="grid justify-items-center gap-1 disabled:opacity-60" :data-testid="`other-pack-${o.expansion.id}`" @click="$emit('open', o.pack)">
                    <!-- El sobre de 240×344 se reduce al 35 % sin cambiar de fichero. -->
                    <span class="relative block overflow-hidden" style="width: 84px; height: 120px">
                        <span class="pointer-events-none absolute left-0 top-0 block origin-top-left" style="width: 240px; transform: scale(0.35)" aria-hidden="true">
                            <PackSleeve :expansion="o.expansion" :rarity="PACK_RARITY[o.pack.type]" />
                        </span>
                        <span class="absolute right-0 top-0 border-2 border-text bg-ink px-1 font-display text-[10px] text-text">×{{ o.count }}</span>
                    </span>
                    <span class="text-[18px] text-text">{{ o.expansion.nombre }}</span>
                </button>
            </li>
        </ul>
        <p class="mt-2 hidden text-center text-muted lg:block" data-testid="featured-footer">Cada expansión llega gratis y se anuncia aquí.</p>
    </div>
</template>
