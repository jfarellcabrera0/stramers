// Efectos visuales de la partida sobre el DOM: números flotantes, estallidos y el ataque que se lanza.
// La lógica de qué mostrar está en visuals.js; aquí solo se dibuja. Todo se desactiva con
// prefers-reduced-motion.
import { useAnimations } from './useAnimations.js';
import { playRarity } from './rarityFx.js';
// «Reducir movimiento» (v0.6/09) parte de prefers-reduced-motion, pero la persona puede cambiarlo.
import { attackScale, reducedMotion } from '@/composables/useComfort.js';

export const keyEl = (root, key) => root.querySelector(`[data-key="${key}"]`);

/** Posición de cada elemento con data-key (y el centro de la mesa) para animar donde estaban. */
export function captureRects(root) {
    const out = {};
    root.querySelectorAll('[data-key]').forEach((el) => {
        out[el.dataset.key] = el.getBoundingClientRect();
    });
    const mid = root.querySelector('.mid');
    if (mid) out.center = mid.getBoundingClientRect();

    return out;
}

function spawnFloat(layer, rect, text, kind, i) {
    const el = document.createElement('div');
    el.className = `float ${kind}`;
    el.textContent = text;
    const big = kind === 'banner' || kind === 'cast';
    // Los bits salen por el borde inferior derecho del retrato y suben sin tapar el nombre del canal (v0.6/36).
    const bit = kind === 'bit';
    el.style.left = `${bit ? rect.right - Math.min(48, rect.width / 3) : rect.left + rect.width / 2}px`;
    el.style.top = `${(bit ? rect.bottom : rect.top + rect.height / 2) - (big ? 0 : i * 18)}px`;
    layer.appendChild(el);
    const rm = reducedMotion();
    const frames = big
        ? [
            { opacity: 0, transform: 'translate(-50%,-50%) scale(.7)' },
            { opacity: 1, transform: 'translate(-50%,-50%) scale(1)', offset: 0.15 },
            { opacity: 1, transform: 'translate(-50%,-50%) scale(1)', offset: 0.75 },
            { opacity: 0, transform: 'translate(-50%,-50%) scale(1)' },
        ]
        : [
            { opacity: 1, transform: 'translate(-50%,-50%)' },
            { opacity: 1, transform: `translate(-50%,${rm ? -50 : -110}%)`, offset: 0.6 },
            { opacity: 0, transform: `translate(-50%,${rm ? -50 : -150}%)` },
        ];
    if (kind === 'dmg' && !big) {
        // Crece en dos fotogramas (de .6 a 1.3 y a 1) y sube mientras se apaga.
        const up = rm ? -50 : -110;
        frames.splice(0, frames.length,
            { opacity: 1, transform: 'translate(-50%,-50%) scale(.6)' },
            { opacity: 1, transform: 'translate(-50%,-50%) scale(1.3)', offset: 0.1 },
            { opacity: 1, transform: 'translate(-50%,-50%) scale(1)', offset: 0.2 },
            { opacity: 1, transform: `translate(-50%,${up}%) scale(1)`, offset: 0.6 },
            { opacity: 0, transform: `translate(-50%,${rm ? -50 : -150}%) scale(1)` });
    }
    const animation = el.animate(frames, { duration: big ? 1100 : 1000, delay: big ? 0 : i * 120, easing: 'steps(8)', fill: 'both' });
    animation.onfinish = () => el.remove();
}

/** Muerte en píxeles: la carta se deshace en una rejilla de 4×4 que desaparece en cuatro pasos. No bloquea nada. */
function pixelDeath(layer, rect) {
    if (reducedMotion()) return;
    const n = 4;
    for (let i = 0; i < n * n; i++) {
        const cell = document.createElement('div');
        cell.className = 'spark death-px';
        const w = rect.width / n;
        const h = rect.height / n;
        cell.style.cssText = `left:${rect.left + (i % n) * w}px;top:${rect.top + Math.floor(i / n) * h}px;width:${w}px;height:${h}px;background:#ece3cc`;
        layer.appendChild(cell);
        const lastStep = 1 + ((i * 7) % n); // en qué paso (1–4) se apaga
        const animation = cell.animate([{ opacity: 1 }, { opacity: 1, offset: (lastStep - 1) / n }, { opacity: 0 }], { duration: 280, easing: 'steps(1)', fill: 'both' });
        animation.onfinish = () => cell.remove();
    }
}

/**
 * Echar un escenario: la ficha antigua (un fantasma en su sitio) sale hacia la izquierda y la nueva entra desde la derecha,
 * ambas en pasos. Con prefers-reduced-motion no se anima nada. No bloquea.
 */
function stageSwap(root, layer, oldRect) {
    if (reducedMotion()) return;
    const tile = root.querySelector('[data-key="stage"]');
    if (oldRect && layer) {
        const ghost = document.createElement('div');
        ghost.className = 'stage-tile stage-ghost';
        ghost.style.cssText = `position:absolute;left:${oldRect.left}px;top:${oldRect.top}px;width:${oldRect.width}px;height:${oldRect.height}px`;
        layer.appendChild(ghost);
        const out = ghost.animate([{ opacity: 1, transform: 'translateX(0)' }, { opacity: 0, transform: 'translateX(-40px)' }], { duration: 280, easing: 'steps(4)', fill: 'both' });
        out.onfinish = () => ghost.remove();
    }
    tile?.animate([{ opacity: 0, transform: 'translateX(40px)' }, { opacity: 1, transform: 'translateX(0)' }], { duration: 280, delay: 140, easing: 'steps(4)', fill: 'backwards' });
}

/** Dibuja los efectos de una acción. `oldRects` son las posiciones antes de aplicarla. */
export function playVisuals(root, layer, visuals, oldRects) {
    const rects = captureRects(root);
    visuals.dying.forEach((uid) => {
        const r = oldRects[uid];
        if (r) pixelDeath(layer, r);
    });
    const perKey = {};
    visuals.floats.forEach((f) => {
        const r = rects[f.key] || oldRects[f.key];
        if (!r) return;
        perKey[f.key] = (perKey[f.key] ?? -1) + 1;
        spawnFloat(layer, r, f.text, f.kind, perKey[f.key]);
    });
    (visuals.played ?? []).forEach((p) => playRarity(root, layer, p.rarity, rects[p.key] ?? oldRects[p.key], p.key));
    if (visuals.stageSwap) stageSwap(root, layer, oldRects.stage);
    if (visuals.shake && !reducedMotion()) {
        const table = root.querySelector('.table');
        if (table) {
            table.classList.remove('shake');
            void table.offsetWidth;
            table.classList.add('shake');
        }
    }
}

/** Flecha de objetivo: un hilo de píxeles del atacante a la víctima durante la anticipación. */
function aimArrow(root, ra, rb) {
    const host = root.querySelector('#fxLayer') ?? document.getElementById('fxLayer') ?? root;
    const x1 = ra.left + ra.width / 2;
    const y1 = ra.top + ra.height / 2;
    const dx = rb.left + rb.width / 2 - x1;
    const dy = rb.top + rb.height / 2 - y1;
    const arrow = document.createElement('div');
    arrow.className = 'aim-arrow';
    arrow.style.cssText = `position:absolute;left:${x1}px;top:${y1}px;width:${Math.hypot(dx, dy)}px;height:4px;transform-origin:0 50%;transform:rotate(${Math.atan2(dy, dx)}rad)`;
    host.appendChild(arrow);

    return arrow;
}

export const ATTACK_ANTICIPATION_MS = 80;
export const ATTACK_HITSTOP_MS = 70;
export const ATTACK_RECOIL_MS = 200;

/**
 * Ataque en tres tiempos: anticipación (80 ms, la carta se encoge y sale la flecha), golpe con hit-stop (70 ms, la víctima
 * parpadea y el tablero vibra 4 px) y retroceso (200 ms). La promesa se resuelve al acabar el golpe (150 ms): el retroceso
 * no bloquea, así que el jugador nunca espera más de 250 ms. Un clic (`skip`) lo termina al instante.
 */
export async function lunge(root, attackerKey, targetKey) {
    const anim = useAnimations();
    if (anim.reducedMotion) return;
    const k = attackScale(); // «animaciones rápidas»: el ataque dura 0,3 s en vez de 0,36 s
    const a = keyEl(root, attackerKey);
    const b = keyEl(root, targetKey);
    if (!a || !b) return;
    const ra = a.getBoundingClientRect();
    const rb = b.getBoundingClientRect();
    const dx = (rb.left + rb.width / 2 - ra.left - ra.width / 2) * 0.75;
    const dy = (rb.top + rb.height / 2 - ra.top - ra.height / 2) * 0.75;
    a.style.zIndex = 5;
    const arrow = aimArrow(root, ra, rb);
    const epoch = anim.epoch;
    try {
        await anim.play('pop', a, { duration: ATTACK_ANTICIPATION_MS * k, frames: [{ transform: 'scale(1)' }, { transform: 'scale(.9)' }] });
        arrow.remove();
        if (anim.epoch !== epoch) return;
        const table = root.querySelector('.table');
        if (table) anim.play('shake', table, { duration: ATTACK_HITSTOP_MS * k, px: 4, parallel: true });
        anim.play('hitstop', b, { parallel: true });
        await anim.play('hitstop', a, { duration: ATTACK_HITSTOP_MS * k, frames: [{ transform: `translate(${dx}px,${dy}px)` }, { transform: `translate(${dx}px,${dy}px)` }] });
    } finally {
        arrow.remove();
        if (anim.epoch !== epoch) a.style.zIndex = '';
    }
    if (anim.epoch !== epoch) return;
    anim.play('slide', a, { duration: ATTACK_RECOIL_MS * k, parallel: true, easing: 'steps(6)', frames: [{ transform: `translate(${dx}px,${dy}px)`, opacity: 1 }, { transform: 'translate(0,0)', opacity: 1 }] })
        .then(() => (a.style.zIndex = ''));
}
