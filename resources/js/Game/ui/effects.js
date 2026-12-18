// Efectos visuales de la partida sobre el DOM: números flotantes, estallidos y el ataque que se lanza.
// La lógica de qué mostrar está en visuals.js; aquí solo se dibuja. Todo se desactiva con
// prefers-reduced-motion.
import { useAnimations } from './useAnimations.js';
import { playRarity } from './rarityFx.js';
// «Reducir movimiento» (v0.6/09) parte de prefers-reduced-motion, pero la persona puede cambiarlo.
import { attackScale, reducedMotion } from '@/composables/useComfort.js';

/** Curva suave de los deslizamientos y entradas (v0.6/60). Los gestos de estilo pixel piden `steps()` explícito. */
export const EASE_OUT = 'cubic-bezier(.22,.61,.36,1)';
/** Duración mínima de cada evento de una respuesta antes de pasar al siguiente (v0.6/60). */
export const EVENT_MIN_MS = 350;
export const FLIP_MS = 280;

export const keyEl = (root, key) => root.querySelector(`[data-key="${key}"]`);

/** Marca atacante y objetivo con un contorno (v0.6/61); devuelve la función que lo quita. */
export function markAttack(root, attackerKey, targetKey) {
    const els = [keyEl(root, attackerKey), keyEl(root, targetKey)].filter(Boolean);
    els.forEach((el, i) => el.classList.add(i === 0 && els.length === 2 ? 'ai-attacker' : 'ai-target'));

    return () => els.forEach((el) => el.classList.remove('ai-attacker', 'ai-target'));
}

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
    const animation = el.animate(frames, { duration: big ? 1100 : 1000, delay: big ? 0 : i * 120, easing: EASE_OUT, fill: 'both' });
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
        const out = ghost.animate([{ opacity: 1, transform: 'translateX(0)' }, { opacity: 0, transform: 'translateX(-40px)' }], { duration: 280, easing: EASE_OUT, fill: 'both' });
        out.onfinish = () => ghost.remove();
    }
    tile?.animate([{ opacity: 0, transform: 'translateX(40px)' }, { opacity: 1, transform: 'translateX(0)' }], { duration: 280, delay: 140, easing: EASE_OUT, fill: 'backwards' });
}

const isCardKey = (key) => /^(h)?\d+$/.test(key);

/**
 * Movimientos continuos (FLIP, v0.6/60): las cartas que han cambiado de sitio desde `oldRects` se deslizan desde su posición anterior;
 * las que entran sin sitio anterior aparecen con un fundido y una escala corta (desde `origin`, si se sabe de dónde vienen).
 * No bloquea. Con «Reducir movimiento» no hace nada.
 */
export function flipCards(root, oldRects, { origin = null, entered = [] } = {}) {
    if (reducedMotion()) return;
    const enteredKeys = new Set(entered.map(String));
    root.querySelectorAll('[data-key]').forEach((el) => {
        const key = el.dataset.key;
        if (!isCardKey(key)) return;
        const now = el.getBoundingClientRect();
        const old = oldRects[key] ?? (enteredKeys.has(key) ? origin : null);
        if (old) {
            const dx = old.left - now.left;
            const dy = old.top - now.top;
            if (Math.abs(dx) < 1 && Math.abs(dy) < 1) return;
            el.animate?.([{ transform: `translate(${dx}px,${dy}px) scale(${old.width && now.width ? old.width / now.width : 1})` }, { transform: 'none' }], { duration: FLIP_MS, easing: EASE_OUT });
        } else if (Object.keys(oldRects).length) {
            el.animate?.([{ opacity: 0, transform: 'scale(.85)' }, { opacity: 1, transform: 'none' }], { duration: FLIP_MS, easing: EASE_OUT });
        }
    });
}

/** Las cartas que salen (sin muerte) se desvanecen y encogen un poco en su sitio anterior. */
export function fadeOut(layer, rect) {
    if (reducedMotion() || !rect) return;
    const ghost = document.createElement('div');
    ghost.className = 'card ghost-out';
    ghost.style.cssText = `position:absolute;left:${rect.left}px;top:${rect.top}px;width:${rect.width}px;height:${rect.height}px;pointer-events:none`;
    layer.appendChild(ghost);
    const a = ghost.animate?.([{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.85)' }], { duration: FLIP_MS, easing: EASE_OUT, fill: 'both' });
    if (a) a.onfinish = () => ghost.remove();
    else ghost.remove();
}

/**
 * Respuesta inmediata (v0.6/60): un fantasma de la carta de la mano vuela a la mesa en cuanto se suelta, antes de la respuesta.
 * `back()` lo devuelve a la mano (animación al revés) si el servidor la rechaza; `done()` lo retira cuando llega el estado real.
 */
export function flyToBoard(root, layer, handRect) {
    if (reducedMotion() || !root || !layer || !handRect) return { target: null, back() {}, done() {} };
    const board = root.querySelector('[data-drop="board"]')?.getBoundingClientRect();
    if (!board) return { target: null, back() {}, done() {} };
    const w = handRect.width;
    const h = handRect.height;
    const target = { left: board.left + board.width / 2 - w / 2, top: board.top + board.height / 2 - h / 2, width: w, height: h };
    const ghost = document.createElement('div');
    ghost.className = 'card fly-ghost';
    ghost.style.cssText = `position:absolute;left:${target.left}px;top:${target.top}px;width:${w}px;height:${h}px;pointer-events:none`;
    layer.appendChild(ghost);
    const dx = handRect.left - target.left;
    const dy = handRect.top - target.top;
    const there = { transform: 'none' };
    const here = { transform: `translate(${dx}px,${dy}px)` };
    ghost.animate?.([here, there], { duration: FLIP_MS, easing: EASE_OUT, fill: 'both' });

    return {
        target,
        back() {
            const a = ghost.animate?.([there, here], { duration: FLIP_MS, easing: EASE_OUT, fill: 'both' });
            if (a) a.onfinish = () => ghost.remove();
            else ghost.remove();
        },
        done() { ghost.remove(); },
    };
}

/**
 * Presenta los efectos evento a evento: cada uno termina (mínimo `minMs`) antes de que empiece el siguiente. Un `skip()` los
 * dibuja de golpe. Los eventos sin efecto visible no esperan.
 */
export async function playEventsInOrder(root, layer, events, cards, me, oldRects, { visualsFor, minMs = EVENT_MIN_MS }) {
    const anim = useAnimations();
    const epoch = anim.epoch;
    // Un `enter` va con el `play` que lo provoca: el efecto de rareza los necesita juntos.
    const groups = [];
    for (const event of events) {
        if (event.type === 'enter' && groups.length) groups[groups.length - 1].push(event);
        else groups.push([event]);
    }
    for (const group of groups) {
        const v = visualsFor(group, cards, me);
        if (!(v.floats.length || v.dying.length || v.played.length || v.stageSwap || v.shake)) continue;
        playVisuals(root, layer, v, oldRects);
        // Tras un clic (`skip`) el resto se dibuja sin esperas.
        if (anim.reducedMotion || anim.epoch !== epoch) continue;
        await anim.play('pop', null, { duration: minMs });
    }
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
        if (table) anim.play('shake', table, { duration: ATTACK_HITSTOP_MS * k, px: 4, parallel: true, easing: 'steps(4)' });
        anim.play('hitstop', b, { parallel: true, easing: 'steps(4)' });
        await anim.play('hitstop', a, { duration: ATTACK_HITSTOP_MS * k, easing: 'steps(4)', frames: [{ transform: `translate(${dx}px,${dy}px)` }, { transform: `translate(${dx}px,${dy}px)` }] });
    } finally {
        arrow.remove();
        if (anim.epoch !== epoch) a.style.zIndex = '';
    }
    if (anim.epoch !== epoch) return;
    anim.play('slide', a, { duration: ATTACK_RECOIL_MS * k, parallel: true, easing: EASE_OUT, frames: [{ transform: `translate(${dx}px,${dy}px)`, opacity: 1 }, { transform: 'translate(0,0)', opacity: 1 }] })
        .then(() => (a.style.zIndex = ''));
}
