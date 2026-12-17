<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { sound } from '@/Game/ui/sound.js';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';
import NavIcon from './NavIcon.vue';
import { activeTab, TABS } from './tabs.js';

// Barra lateral de escritorio (v0.6/23, GAP-095): sustituye a la barra inferior a partir de 1024 px.
const props = defineProps({
    url: { type: String, required: true },
    coins: { type: Number, default: 0 },
    // Partida en curso y dificultad propuesta: solo Inicio las comparte; el servidor decide si no vienen.
    currentMatch: { type: [Number, String], default: null },
    difficulty: { type: String, default: null },
});

const active = computed(() => activeTab(props.url));
const settingsActive = computed(() => String(props.url).split(/[?#]/)[0].startsWith('/ajustes'));
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col gap-4 border-r-[3px] border-line bg-panel p-3 lg:flex"
        data-testid="sidebar"
    >
        <Link :href="route('menu')" class="font-display text-[14px] uppercase tracking-widest text-live" data-testid="side-logo" aria-label="Inicio">STRAMERS</Link>

        <!-- Igual que en Inicio: POST a la partida con la dificultad propuesta; con una en curso, la continúa. -->
        <Link
            v-if="currentMatch"
            :href="route('match.show', currentMatch)"
            class="flex min-h-[56px] w-full items-center justify-center border-[3px] border-action bg-action px-3 text-center font-display text-[12px] uppercase text-ink shadow-pixel"
            data-testid="side-play"
        >
            Continuar
        </Link>
        <Link
            v-else
            :href="route('match.store')"
            method="post"
            as="button"
            :data="difficulty ? { difficulty } : {}"
            class="flex min-h-[56px] w-full items-center justify-center border-[3px] border-action bg-action px-3 text-center font-display text-[12px] uppercase text-ink shadow-pixel active:translate-x-[2px] active:translate-y-[2px] active:shadow-none"
            data-testid="side-play"
        >
            Jugar
        </Link>

        <nav aria-label="Navegación principal" class="flex-1">
            <ul class="grid gap-1">
                <li v-for="tab in TABS" :key="tab.key">
                    <Link
                        :href="route(tab.route)"
                        :aria-current="active === tab.key && !settingsActive ? 'page' : undefined"
                        :data-testid="`side-${tab.key}`"
                        @click="sound.play('clic')"
                        :class="[
                            'flex min-h-[48px] items-center gap-3 border-l-[3px] px-3 text-[18px] leading-none',
                            active === tab.key && !settingsActive ? 'border-live bg-panel-2 text-text' : 'border-transparent text-muted hover:text-text',
                        ]"
                    >
                        <NavIcon :name="tab.icon" />
                        <span>{{ tab.label }}</span>
                    </Link>
                </li>
            </ul>
        </nav>

        <div class="grid gap-2">
            <span class="flex items-center gap-2 px-3 text-[18px] text-coin" data-testid="side-coins" :aria-label="`Monedas: ${coins}`">
                <PixelIcon name="coins" :size="24" />
                {{ coins }}
            </span>
            <Link
                :href="route('settings.index')"
                :aria-current="settingsActive ? 'page' : undefined"
                data-testid="side-settings"
                :class="[
                    'flex min-h-[48px] items-center border-l-[3px] px-3 text-[18px] leading-none',
                    settingsActive ? 'border-live bg-panel-2 text-text' : 'border-transparent text-muted hover:text-text',
                ]"
            >
                Ajustes
            </Link>
        </div>
    </aside>
</template>
