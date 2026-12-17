<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Card from '@/Components/Card/Card.vue';
import { CATEGORY_LABEL, RARITY_LABEL } from '@/Components/Card/labels.js';

const props = defineProps({
    categories: Array,
    rarities: Array,
    // Solo al editar: la carta existente. El slug es inmutable: se muestra pero no se envía.
    card: { type: Object, default: null },
});

const editing = props.card !== null;

const form = useForm({
    name: props.card?.name ?? '',
    ...(editing ? { obtainable: props.card.obtainable } : { slug: '' }),
    category: props.card?.category ?? 'streamer',
    rarity: props.card?.rarity ?? 'comun',
    cost: props.card?.cost ?? 1,
    atk: props.card?.atk ?? 1,
    hp: props.card?.hp ?? 1,
    text: props.card?.text ?? '',
    image: null,
});

const isMeme = computed(() => form.category === 'meme');

// Vista previa con el mismo componente que el catálogo (sin imagen usa el sprite).
const preview = computed(() => ({
    slug: props.card?.slug ?? (form.slug || 'nueva-carta'),
    name: form.name || 'Nueva carta',
    category: form.category,
    rarity: form.rarity,
    cost: form.cost ?? 0,
    atk: isMeme.value ? null : form.atk,
    hp: isMeme.value ? null : form.hp,
    text: form.text,
    image_url: props.card?.image_url ?? null,
}));

// PHP no lee un PUT con archivos: al editar se envía por POST con _method=put.
const submit = () => {
    if (editing) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.cards.update', props.card.id), { forceFormData: true });
    } else {
        form.post(route('admin.cards.store'), { forceFormData: true });
    }
};

const field = 'min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell :back="route('admin.cards.index')" :title="editing ? 'Editar carta' : 'Nueva carta'">
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]">{{ editing ? 'Editar carta' : 'Nueva carta' }}</h1>
            <p v-if="!editing" class="mt-2 text-muted">Nace no obtenible: no sale en sobres hasta que se marque como obtenible.</p>
            <p v-else class="mt-2 text-muted">El slug no se puede cambiar. Las colecciones y los mazos conservan la carta.</p>
        </Panel>

        <form class="grid gap-3" novalidate @submit.prevent="submit">
            <label class="block text-muted">
                Nombre
                <input id="name" v-model="form.name" type="text" :class="field" required maxlength="255" />
                <span v-if="form.errors.name" class="block text-live" data-error="name">{{ form.errors.name }}</span>
            </label>

            <label v-if="!editing" class="block text-muted">
                Slug
                <input id="slug" v-model="form.slug" type="text" :class="field" required maxlength="40" />
                <span v-if="form.errors.slug" class="block text-live" data-error="slug">{{ form.errors.slug }}</span>
            </label>
            <p v-else class="text-muted">Slug: <span class="text-text" data-testid="slug">{{ card.slug }}</span></p>

            <label v-if="editing" class="flex min-h-[44px] items-center gap-2 text-muted">
                <input id="obtainable" v-model="form.obtainable" type="checkbox" :disabled="card.is_token" class="size-5" />
                <span>Obtenible (puede salir en sobres)<span v-if="card.is_token"> · una invocación nunca lo es</span></span>
            </label>

            <div class="grid grid-cols-2 gap-3">
                <label class="block text-muted">
                    Categoría
                    <select id="category" v-model="form.category" :class="field">
                        <option v-for="c in categories" :key="c" :value="c">{{ CATEGORY_LABEL[c] }}</option>
                    </select>
                    <span v-if="form.errors.category" class="block text-live" data-error="category">{{ form.errors.category }}</span>
                </label>
                <label class="block text-muted">
                    Rareza
                    <select id="rarity" v-model="form.rarity" :class="field">
                        <option v-for="r in rarities" :key="r" :value="r">{{ RARITY_LABEL[r] }}</option>
                    </select>
                    <span v-if="form.errors.rarity" class="block text-live" data-error="rarity">{{ form.errors.rarity }}</span>
                </label>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <label class="block text-muted">
                    Coste
                    <input id="cost" v-model.number="form.cost" type="number" min="0" max="30" :class="field" required />
                    <span v-if="form.errors.cost" class="block text-live" data-error="cost">{{ form.errors.cost }}</span>
                </label>
                <label v-if="!isMeme" class="block text-muted">
                    Daño
                    <input id="atk" v-model.number="form.atk" type="number" min="0" max="30" :class="field" required />
                    <span v-if="form.errors.atk" class="block text-live" data-error="atk">{{ form.errors.atk }}</span>
                </label>
                <label v-if="!isMeme" class="block text-muted">
                    Vida
                    <input id="hp" v-model.number="form.hp" type="number" min="0" max="30" :class="field" required />
                    <span v-if="form.errors.hp" class="block text-live" data-error="hp">{{ form.errors.hp }}</span>
                </label>
            </div>

            <label class="block text-muted">
                Texto
                <textarea id="text" v-model="form.text" rows="3" maxlength="255" :class="field"></textarea>
                <span v-if="form.errors.text" class="block text-live" data-error="text">{{ form.errors.text }}</span>
            </label>

            <label class="block text-muted">
                Imagen (PNG, JPG o WebP, 2 MB como máximo; se guarda a 274×364)
                <input
                    id="image"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="block w-full text-text"
                    @change="form.image = $event.target.files[0] ?? null"
                />
                <span v-if="form.errors.image" class="block text-live" data-error="image">{{ form.errors.image }}</span>
            </label>

            <div class="flex justify-center">
                <Card :card="preview" large />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
            >
                {{ editing ? 'Guardar cambios' : 'Crear carta' }}
            </button>
            <PixelButton :href="route('admin.cards.index')">Cancelar</PixelButton>
        </form>
    </AppShell>
</template>
