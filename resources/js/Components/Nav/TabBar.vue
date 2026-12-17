<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { sound } from '@/Game/ui/sound.js';
import NavIcon from './NavIcon.vue';
import { activeTab, TABS } from './tabs.js';

const props = defineProps({
    url: { type: String, required: true },
});

const active = computed(() => activeTab(props.url));
</script>

<template>
    <nav
        class="safe-bottom fixed inset-x-0 bottom-0 z-20 border-t-[3px] border-line bg-panel"
        aria-label="Navegación principal"
    >
        <ul class="mx-auto grid max-w-xl grid-cols-5">
            <li v-for="tab in TABS" :key="tab.key">
                <Link
                    :href="route(tab.route)"
                    :aria-current="active === tab.key ? 'page' : undefined"
                    :data-testid="`tab-${tab.key}`"
                    @click="sound.play('clic')"
                    :class="[
                        'flex min-h-[64px] min-w-[78px] flex-col items-center justify-center gap-1 border-t-[3px] px-1 text-[18px] leading-none',
                        active === tab.key ? 'border-live bg-panel-2 text-text' : 'border-transparent text-muted',
                    ]"
                >
                    <NavIcon :name="tab.icon" />
                    <span>{{ tab.label }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
