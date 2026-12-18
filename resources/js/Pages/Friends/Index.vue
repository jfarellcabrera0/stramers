<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

const props = defineProps({
    friendCode: { type: String, default: '' },
    friends: { type: Array, default: () => [] },
    pending: { type: Array, default: () => [] },
});

// Estado en línea (v0.6/48, GAP-095): en línea = en el menú o jugando; el resto, desconectados.
const online = computed(() => props.friends.filter((f) => f.status === 'menu' || f.status === 'playing'));
const offline = computed(() => props.friends.filter((f) => f.status !== 'menu' && f.status !== 'playing'));

const groups = computed(() =>
    [
        { key: 'online', title: 'En línea', friends: online.value },
        { key: 'offline', title: 'Desconectados', friends: offline.value },
    ].filter((g) => g.friends.length > 0),
);

const ago = (iso) => {
    if (!iso) return 'Sin conexión reciente';
    const minutes = Math.max(1, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
    if (minutes < 60) return `Hace ${minutes} min`;
    const hours = Math.floor(minutes / 60);
    return hours < 24 ? `Hace ${hours} h` : `Hace ${Math.floor(hours / 24)} d`;
};

const activity = (friend) => {
    if (friend.status === 'playing') return `Jugando · turno ${friend.turn}`;
    if (friend.status === 'menu') return 'En el menú';
    return ago(friend.lastSeenAt);
};

const page = usePage();
const status = computed(() => page.props.flash?.status);

const form = useForm({ nick: '', code: '' });

const respond = (request, action) => router.post(route(`friends.requests.${action}`, request.id), {}, { preserveScroll: true });

// Eliminar pide confirmación: primero se marca al amigo y después se confirma.
const confirming = ref(null);
const removing = ref(false);

const remove = (friend) => {
    removing.value = true;
    router.delete(route('friends.destroy', friend.nick), {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            confirming.value = null;
        },
    });
};

// Invitar a una partida entre amigos (CAP18-F01-AC01): el servidor decide el remitente y devuelve el motivo si no procede.
const invite = (friend) => router.post(route('friends.invite', friend.nick), {}, { preserveScroll: true });

// Se envía el nick o el código, el que esté escrito; el código tiene prioridad (GAP-095).
const send = () => form.post(route('friends.requests.store'), { preserveScroll: true, onSuccess: () => form.reset('nick', 'code') });

const field = 'min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell title="Amigos">
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">Amigos</h1>
        </Panel>

        <Panel v-if="friendCode" class="mb-4">
            <p class="text-muted">Tu código de amigo</p>
            <p class="font-display text-[14px] text-text" data-testid="own-code">{{ friendCode }}</p>
        </Panel>

        <Panel class="mb-4">
            <form class="grid gap-3" novalidate @submit.prevent="send">
                <label class="block text-muted">
                    Añadir un amigo por su nick
                    <input id="nick" v-model="form.nick" type="text" maxlength="20" autocomplete="off" :class="field" data-testid="friend-nick" />
                    <span v-if="form.errors.nick" class="block text-live" data-error="nick">{{ form.errors.nick }}</span>
                </label>
                <label class="block text-muted">
                    O por su código de amigo
                    <input id="code" v-model="form.code" type="text" maxlength="20" autocomplete="off" placeholder="ST-XXXX" :class="field" data-testid="friend-code" />
                    <span v-if="form.errors.code" class="block text-live" data-error="code">{{ form.errors.code }}</span>
                </label>
                <p v-if="status" class="text-ok" data-testid="status">{{ status }}</p>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
                    data-testid="friend-send"
                >
                    Enviar solicitud
                </button>
            </form>
        </Panel>

        <Panel v-if="page.props.errors?.invitation" class="mb-4">
            <p class="text-live" data-error="invitation">{{ page.props.errors.invitation }}</p>
        </Panel>

        <Panel class="mb-4" data-testid="pending">
            <h2 class="font-display uppercase text-[10px]">Solicitudes recibidas</h2>
            <p v-if="pending.length === 0" class="mt-2 text-muted" data-testid="pending-empty">No tienes solicitudes pendientes</p>
            <ul v-else class="mt-3 space-y-3">
                <li v-for="request in pending" :key="request.id" :data-request="request.id">
                    <p class="font-display text-[10px]" data-testid="pending-nick">{{ request.nick }}</p>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <PixelButton primary data-testid="accept" @click="respond(request, 'accept')">Aceptar</PixelButton>
                        <PixelButton data-testid="reject" @click="respond(request, 'reject')">Rechazar</PixelButton>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel class="mb-4" data-testid="friends">
            <h2 class="font-display uppercase text-[10px]">Tus amigos</h2>
            <p v-if="friends.length === 0" class="mt-2 text-muted" data-testid="friends-empty">Todavía no tienes amigos</p>
            <template v-else>
                <section v-for="group in groups" :key="group.key" class="mt-3" :data-group="group.key">
                    <h3 class="font-display uppercase text-[9px] text-muted" data-testid="group-title">{{ group.title }} · {{ group.friends.length }}</h3>
                    <ul class="mt-2 space-y-2">
                        <li v-for="friend in group.friends" :key="friend.id" class="border-[3px] border-line bg-panel-2 p-2" data-testid="friend">
                            <p class="font-display text-[10px]" data-testid="friend-nick-label">{{ friend.nick }}</p>
                            <p class="text-muted" :data-status="friend.status" data-testid="friend-activity">{{ activity(friend) }}</p>
                            <div v-if="confirming === friend.id" class="mt-2" data-testid="confirm">
                                <p class="mb-2 text-live">¿Eliminar a {{ friend.nick }} de tus amigos? Dejaréis de ser amigos los dos.</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <PixelButton primary :disabled="removing" data-testid="confirm-yes" @click="remove(friend)">Sí, eliminar</PixelButton>
                                    <PixelButton data-testid="confirm-no" @click="confirming = null">Cancelar</PixelButton>
                                </div>
                            </div>
                            <div v-else class="mt-2 grid grid-cols-2 gap-3">
                                <PixelButton primary data-testid="invite" @click="invite(friend)">Retar</PixelButton>
                                <PixelButton :href="route('players.show', friend.nick)" data-testid="profile">Perfil</PixelButton>
                                <PixelButton :href="route('messages.show', friend.nick)" primary data-testid="message">Chat</PixelButton>
                                <PixelButton data-testid="remove" @click="confirming = friend.id">Eliminar</PixelButton>
                            </div>
                        </li>
                    </ul>
                </section>
            </template>
        </Panel>
    </AppShell>
</template>
