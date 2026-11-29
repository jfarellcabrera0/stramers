<script setup>
import { ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

// Campana de notificaciones del menú: muestra cuántas hay sin leer (nada si son 0) y abre el panel,
// que las pide al servidor (más recientes primero) y las marca como leídas.
const props = defineProps({
    unread: { type: Number, default: 0 },
    // Cómo se piden las notificaciones; por defecto GET /notificaciones.
    load: { type: Function, default: () => window.axios.get(route('notifications.index')).then((r) => r.data) },
});

const count = ref(props.unread);
watch(() => props.unread, (n) => (count.value = n));

const open = ref(false);
const items = ref([]);
const error = ref(false);

async function toggle() {
    open.value = !open.value;
    if (!open.value) return;
    error.value = false;
    try {
        const data = await props.load();
        items.value = data.items;
        count.value = 0; // al abrir el panel, todas pasan a leídas
    } catch (e) {
        error.value = true;
    }
}
</script>

<template>
    <div class="relative inline-block">
        <button
            type="button"
            class="relative flex min-h-[44px] min-w-[44px] items-center justify-center border-[3px] border-line bg-panel-2 shadow-pixel"
            :aria-label="count > 0 ? `Notificaciones: ${count} sin leer` : 'Notificaciones'"
            :aria-expanded="open"
            data-testid="bell"
            @click="toggle"
        >
            <span aria-hidden="true" class="font-display text-[14px]">🔔</span>
            <span
                v-if="count > 0"
                class="absolute -right-2 -top-2 min-w-[22px] border-2 border-ink bg-live px-1 text-center font-display text-[9px] leading-[18px] text-white"
                data-testid="bell-count"
            >{{ count }}</span>
        </button>

        <div v-if="open" class="absolute right-0 z-20 mt-2 w-[min(320px,calc(100vw-32px))] border-[3px] border-line bg-panel p-3 shadow-pixel-lg" role="region" aria-label="Notificaciones">
            <p v-if="error" class="text-live" data-testid="bell-error">No se han podido cargar las notificaciones</p>
            <p v-else-if="items.length === 0" class="text-muted" data-testid="bell-empty">No tienes notificaciones</p>
            <ul v-else class="space-y-2">
                <li v-for="item in items" :key="item.id" data-testid="bell-item">
                    <Link v-if="item.url" :href="item.url" class="block text-text">{{ item.text }}</Link>
                    <template v-else>{{ item.text }}</template>
                </li>
            </ul>
        </div>
    </div>
</template>
