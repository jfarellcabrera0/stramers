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
    summary: { type: Object, default: null }, // { turns, cardsPlayed, damage, topDamageSource }: cifras de la partida contra la IA (CAP23, v0.6/32)
    progress: { type: Object, default: null }, // { level, into, needed, ratio, max }: barra de nivel con la XP ya sumada
    rivalViewers: { type: Number, default: null }, // viewers que le quedaban al rival: el mensaje amable de la derrota
    topCardName: { type: String, default: null }, // nombre de la carta que más daño hizo al jugador
});
defineEmits(['again', 'back', 'rematch']);

const title = computed(() => ({ win: '¡Has ganado!', lose: 'Has perdido', draw: 'Empate' })[props.result]);
const banner = computed(() => ({ win: 'VICTORIA', lose: 'DERROTA', draw: 'EMPATE' })[props.result]);
const turnLine = computed(() => (props.summary?.turns > 0 && props.result === 'win' ? `Has ganado en el turno ${props.summary.turns}` : null));
const message = computed(() => {
    if (props.reason === 'forfeit') return props.result === 'win' ? 'Tu rival ha perdido por abandono.' : 'Has perdido por abandono.';
    if (props.reason === 'grefg') return props.result === 'win' ? 'Tu TheGrefg ha batido el récord.' : 'El TheGrefg del rival ha batido el récord.';

    return {
        win: 'El canal rival se ha quedado sin viewers.',
        lose: 'Tu canal se ha quedado sin viewers.',
        draw: 'Los dos canales se han quedado sin viewers a la vez.',
    }[props.result];
});
// Rebote y brillo solo si la persona no pidió movimiento reducido (v0.6/32).
const calm = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true;
const gentle = computed(() => (props.result === 'lose' && props.rivalViewers > 0 && !props.reason ? `Casi. Al rival le quedaban ${props.rivalViewers} viewers.` : null));
const stats = computed(() => (props.summary ? [['turnos', props.summary.turns], ['daño', props.summary.damage], ['cartas jugadas', props.summary.cardsPlayed]] : []));
const bar = computed(() => (props.progress ? Math.round(Math.min(1, Math.max(0, props.progress.ratio)) * 100) : null));
const coins = computed(() => (props.result === 'win' && props.reward?.coins > 0 ? props.reward.coins : 0));
const capReached = computed(() => props.result === 'win' && props.reward?.dailyCapReached === true);
const packNames = { normal: 'Normal', super: 'Súper', mega: 'Mega' };
const wonPack = computed(() => (props.result === 'win' && props.reward?.pack ? props.reward.pack : null));
</script>

<template>
    <div class="overlay" data-testid="end">
        <div class="box res-box" :class="[`res-${result}`, { 'res-fx': !calm }]" role="dialog" aria-modal="true" aria-labelledby="end-title" data-testid="end-box">
            <h2 id="end-title" class="res-sr" data-testid="end-title">{{ title }}</h2>
            <div class="res-banner" aria-hidden="true" data-testid="end-banner">{{ banner }}</div>
            <p v-if="turnLine" class="res-sub" data-testid="end-turn">{{ turnLine }}</p>
            <p class="res-sub" data-testid="end-message">{{ gentle ?? message }}</p>
            <ul v-if="stats.length" class="res-stats" data-testid="end-stats">
                <li v-for="[label, value] in stats" :key="label"><strong>{{ value }}</strong> {{ label }}</li>
            </ul>
            <p v-if="friend && rivalNick" class="res-sub" data-testid="end-rival" :style="rivalDeleted ? 'color: var(--muted)' : null">Contra {{ rivalNick }}</p>
            <div v-if="coins || capReached || xp > 0 || wonPack" class="res-rewards">
                <span v-if="coins" class="res-card coin" data-testid="reward-coins"><PixelIcon name="coins" :size="24" />+{{ coins }} {{ coins === 1 ? 'moneda' : 'monedas' }}</span>
                <span v-else-if="capReached" class="res-card coin" data-testid="reward-cap">Ya has llegado al máximo de monedas de hoy</span>
                <span v-if="xp > 0" class="res-card xp" data-testid="reward-xp"><PixelIcon name="star" :size="24" />+{{ xp }} XP</span>
                <span v-if="wonPack" class="res-card" data-testid="reward-pack">+1 sobre {{ packNames[wonPack] ?? wonPack }} sin abrir</span>
            </div>
            <div v-if="progress" class="res-level" data-testid="end-level">
                <div class="res-level-head">
                    <span>Nivel {{ progress.level }}</span>
                    <span v-if="!progress.max" data-testid="end-level-xp">{{ progress.into }}/{{ progress.needed }} XP</span>
                </div>
                <div class="res-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="bar"><div class="res-fill" :style="{ width: `${bar}%` }"></div></div>
            </div>
            <p v-if="levelUp" class="reward">
                <span class="float banner level-up" data-testid="level-up">¡Nivel {{ levelUp.level }}!</span>
            </p>
            <p v-if="levelUp?.levels?.length > 1" class="reward"><span class="chip" data-testid="level-up-count">Has subido {{ levelUp.levels.length }} niveles</span></p>
            <p v-if="levelUp?.coins > 0" class="reward"><span class="chip coin" data-testid="level-up-coins"><PixelIcon name="coins" :size="16" />+{{ levelUp.coins }} {{ levelUp.coins === 1 ? 'moneda' : 'monedas' }} por subir de nivel</span></p>
            <p v-for="a in achievements" :key="a.slug" class="reward"><span class="chip coin" data-testid="achievement">Logro: {{ a.name }} (+{{ a.reward }})</span></p>
            <div v-if="result === 'lose' && topCardName" class="res-lost">
                <small>Lo que te ganó</small>
                <p data-testid="end-top-damage">La carta que más daño te hizo: {{ topCardName }}</p>
            </div>
            <p v-if="error" class="reward" data-testid="rematch-error" role="alert">{{ error }}</p>
            <p v-if="friend && rivalDeleted" data-testid="rematch-unavailable" style="color: var(--muted)">Jugador eliminado: no se puede pedir la revancha</p>
            <div class="res-actions">
                <button v-if="friend" class="btn primary res-main" :disabled="busy || rivalDeleted" data-testid="rematch" @click="$emit('rematch')">Revancha</button>
                <button v-if="!friend" class="btn primary res-main" data-testid="again" @click="$emit('again')">Otra partida</button>
                <button class="btn res-back" data-testid="back" @click="$emit('back')">Volver al menú</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.res-box { width: 100%; max-width: 420px; max-height: 100%; box-sizing: border-box; gap: 8px; padding: 14px; overflow-x: hidden; }
.res-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.res-banner { font-family: var(--font-display); font-size: clamp(22px, 8vw, 34px); letter-spacing: 2px; color: var(--live-text); text-shadow: 3px 3px 0 var(--shadow); overflow-wrap: anywhere; }
.res-win { border-color: var(--ok, #7ac74f); }
.res-win .res-banner { color: var(--action); }
.res-sub { margin: 0; font-size: 18px; }
.res-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; list-style: none; margin: 0; padding: 0; color: var(--muted); font-size: 18px; }
.res-stats li { background: var(--ink); border: 2px solid var(--line); padding: 6px 2px; min-width: 0; }
.res-stats strong { display: block; color: var(--text); font-size: 22px; }
.res-rewards { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 8px; }
.res-card { display: flex; flex-direction: column; align-items: center; gap: 4px; background: var(--ink); border: 2px solid var(--line); padding: 8px 4px; color: var(--text); font-size: 18px; min-width: 0; }
.res-card.coin svg { color: var(--c-meme); }
.res-card.xp svg { color: var(--r-legendaria); }
.res-level { display: flex; flex-direction: column; gap: 4px; color: var(--muted); font-size: 18px; background: var(--ink); border: 2px solid var(--line); padding: 6px 8px; }
.res-level-head { display: flex; justify-content: space-between; }
.res-track { height: 10px; background: color-mix(in srgb, var(--muted) 30%, transparent); overflow: hidden; }
.res-fill { height: 100%; background: var(--r-legendaria); }
.res-lost { background: var(--ink); border: 2px solid var(--line); padding: 6px 8px; text-align: left; }
.res-lost small { color: var(--card-key); font-size: 18px; text-transform: uppercase; }
.res-lost p { color: var(--text); }
.res-actions { display: flex; flex-direction: column; gap: 8px; }
.res-main { width: 100%; min-height: 48px; background: var(--card-key); border-color: var(--card-bits-bevel); color: var(--ink); }
.res-back { width: 100%; min-height: 44px; background: transparent; border: 3px dashed var(--card-key); color: var(--card-key); box-shadow: none; }
@media (prefers-reduced-motion: no-preference) {
    .res-fx.res-win { animation: res-bounce 0.7s ease-out, res-glow 1.6s ease-in-out infinite alternate; }
}
@keyframes res-bounce { 0% { transform: scale(0.6); } 60% { transform: scale(1.08); } 100% { transform: scale(1); } }
@keyframes res-glow { from { box-shadow: 0 0 6px var(--ok, #7ac74f); } to { box-shadow: 0 0 28px var(--ok, #7ac74f); } }
</style>
