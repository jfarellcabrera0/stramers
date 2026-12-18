<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import FriendList from '@/Components/Social/FriendList.vue';
import FriendSheet from '@/Components/Social/FriendSheet.vue';
import { activity } from '@/Components/Social/presence.js';

const props = defineProps({
    friendCode: { type: String, default: '' },
    friends: { type: Array, default: () => [] },
    pending: { type: Array, default: () => [] },
});

// Amigo elegido: por defecto, el primero. En escritorio su ficha va a la derecha (v0.6/57).
const chosen = ref(null);
const selected = computed(() => props.friends.find((f) => f.nick === chosen.value) ?? props.friends[0] ?? null);

const page = usePage();
const status = computed(() => page.props.flash?.status);

const form = useForm({ nick: '', code: '' });

const respond = (request, action) => router.post(route(`friends.requests.${action}`, request.id), {}, { preserveScroll: true });

// Se envía el nick o el código, el que esté escrito; el código tiene prioridad (GAP-095).
const send = () => form.post(route('friends.requests.store'), { preserveScroll: true, onSuccess: () => form.reset('nick', 'code') });

const submit =
    'flex min-h-[44px] w-full items-center justify-center border-[3px] border-action bg-action px-3 py-2 font-display text-[10px] uppercase text-ink shadow-pixel disabled:opacity-50';
const field = 'min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell title="Amigos">
        <h1 class="mb-3 font-display uppercase text-[12px]">Amigos</h1>

        <div class="grid gap-4 lg:grid-cols-[minmax(240px,300px)_minmax(0,1fr)_minmax(220px,280px)]">
            <div data-testid="friends-column">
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
                        <button type="submit" :disabled="form.processing" :class="submit" data-testid="friend-send">Enviar solicitud</button>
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
                    <FriendList :friends="friends" :active="selected?.nick" selectable @select="chosen = $event.nick" />
                </Panel>
            </div>

            <Panel class="hidden lg:block" data-testid="conversation-column">
                <template v-if="selected">
                    <p class="font-display uppercase text-[10px]">{{ selected.nick }}</p>
                    <p class="mt-2 text-muted">Abre la conversación para escribirle.</p>
                    <div class="mt-3 max-w-[200px]">
                        <PixelButton :href="route('messages.show', selected.nick)" primary>Abrir chat</PixelButton>
                    </div>
                </template>
                <p v-else class="text-muted">Añade un amigo para charlar.</p>
            </Panel>

            <Panel v-if="selected" class="mb-4" data-testid="sheet-column">
                <FriendSheet :key="selected.nick" :friend="selected" :activity="activity(selected)" chat-link />
            </Panel>
        </div>
    </AppShell>
</template>
