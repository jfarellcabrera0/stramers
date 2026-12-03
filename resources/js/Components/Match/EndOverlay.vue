<script setup>
import { computed } from 'vue';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Fin de la partida: resultado (victoria, derrota o empate) y los botones «Otra partida» y «Volver al menú».
const props = defineProps({
    result: { type: String, required: true }, // win | lose | draw
    reason: { type: String, default: null }, // grefg si ha ganado por el récord; forfeit si perdió por abandono (CAP18-F02-AC05)
    xp: { type: Number, default: null }, // XP ganada: la dan todas las partidas válidas (CAP13-F01-AC01)
    reward: { type: Object, default: null }, // { coins, dailyCapReached }: solo la victoria da monedas (CAP11-F02)
    levelUp: { type: Object, default: null }, // { from, level, levels[], coins }: niveles cruzados con la partida (CAP13-F01-AC03)
    achievements: { type: Array, default: () => [] }, // [{ slug, name, icon, reward }]: logros desbloqueados con la partida (CAP14-F01-AC05)
    friend: { type: Boolean, default: false }, // partida entre amigos: sin «Otra partida» (crearía una contra la IA): «Revancha» (CAP18-F03-AC03)
    rivalNick: { type: String, default: null }, // nick del rival en una partida entre amigos
    rivalDeleted: { type: Boolean, default: false }, // su cuenta se borró: en gris y sin revancha (CAP18-F03-AC04)
    busy: { type: Boolean, default: false }, // revancha en camino: el botón espera
    error: { type: String, default: '' }, // motivo del servidor si no se pudo pedir la revancha (el mismo que al invitar)
});
defineEmits(['again', 'back', 'rematch']);

const title = computed(() => ({ win: '¡Has ganado!', lose: 'Has perdido', draw: 'Empate' })[props.result]);
const message = computed(() => {
    if (props.reason === 'forfeit') return props.result === 'win' ? 'Tu rival ha perdido por abandono.' : 'Has perdido por abandono.';
    if (props.reason === 'grefg') return props.result === 'win' ? 'Tu TheGrefg ha batido el récord.' : 'El TheGrefg del rival ha batido el récord.';

    return {
        win: 'El canal rival se ha quedado sin viewers.',
        lose: 'Tu canal se ha quedado sin viewers.',
        draw: 'Los dos canales se han quedado sin viewers a la vez.',
    }[props.result];
});
const coins = computed(() => (props.result === 'win' && props.reward?.coins > 0 ? props.reward.coins : 0));
const capReached = computed(() => props.result === 'win' && props.reward?.dailyCapReached === true);
</script>

<template>
    <div class="overlay" data-testid="end">
        <div class="box" role="dialog" aria-modal="true" aria-labelledby="end-title">
            <h2 id="end-title" data-testid="end-title">{{ title }}</h2>
            <p data-testid="end-message">{{ message }}</p>
            <p v-if="friend && rivalNick" data-testid="end-rival" :style="rivalDeleted ? 'color: var(--muted)' : null">Contra {{ rivalNick }}</p>
            <p v-if="levelUp" class="reward">
                <span class="float banner level-up" data-testid="level-up">¡Nivel {{ levelUp.level }}!</span>
            </p>
            <p v-if="levelUp?.levels?.length > 1" class="reward"><span class="chip" data-testid="level-up-count">Has subido {{ levelUp.levels.length }} niveles</span></p>
            <p v-if="levelUp?.coins > 0" class="reward"><span class="chip coin" data-testid="level-up-coins"><PixelIcon name="coins" :size="16" />+{{ levelUp.coins }} {{ levelUp.coins === 1 ? 'moneda' : 'monedas' }} por subir de nivel</span></p>
            <p v-for="a in achievements" :key="a.slug" class="reward"><span class="chip coin" data-testid="achievement">Logro: {{ a.name }} (+{{ a.reward }})</span></p>
            <p v-if="xp > 0" class="reward"><span class="chip" data-testid="reward-xp">+{{ xp }} XP</span></p>
            <p v-if="coins" class="reward"><span class="chip coin" data-testid="reward-coins"><PixelIcon name="coins" :size="16" />+{{ coins }} {{ coins === 1 ? 'moneda' : 'monedas' }}</span></p>
            <p v-else-if="capReached" class="reward"><span class="chip coin" data-testid="reward-cap">Ya has llegado al máximo de monedas de hoy</span></p>
            <p v-if="error" class="reward" data-testid="rematch-error" role="alert">{{ error }}</p>
            <p v-if="friend && rivalDeleted" data-testid="rematch-unavailable" style="color: var(--muted)">Jugador eliminado: no se puede pedir la revancha</p>
            <button v-if="friend" class="btn primary" style="min-height: 44px" :disabled="busy || rivalDeleted" data-testid="rematch" @click="$emit('rematch')">Revancha</button>
            <button v-if="!friend" class="btn primary" data-testid="again" @click="$emit('again')">Otra partida</button>
            <button class="btn" style="min-height: 44px" data-testid="back" @click="$emit('back')">Volver al menú</button>
        </div>
    </div>
</template>
