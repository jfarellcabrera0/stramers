// Efectos visuales de la partida sobre el DOM: números flotantes, estallidos y el ataque que se lanza.
// La lógica de qué mostrar está en visuals.js; aquí solo se dibuja. Todo se desactiva con
// prefers-reduced-motion.
const reducedMotion = () => !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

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
    el.style.left = `${rect.left + rect.width / 2}px`;
    el.style.top = `${rect.top + rect.height / 2 - (big ? 0 : i * 18)}px`;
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
    const animation = el.animate(frames, { duration: big ? 1100 : 1000, delay: big ? 0 : i * 120, easing: 'steps(8)', fill: 'both' });
    animation.onfinish = () => el.remove();
}

function burst(layer, rect) {
    if (reducedMotion()) return;
    const cx = rect.left + rect.width / 2;
    const cy = rect.top + rect.height / 2;
    const colors = ['#ece3cc', '#d64545', '#d9a43a', '#8a5cc7'];
    for (let i = 0; i < 14; i++) {
        const spark = document.createElement('div');
        spark.className = 'spark';
        spark.style.left = `${cx}px`;
        spark.style.top = `${cy}px`;
        spark.style.background = colors[i % colors.length];
        layer.appendChild(spark);
        const angle = (i / 14) * Math.PI * 2 + Math.random() * 0.4;
        const dist = 30 + Math.random() * 40;
        const animation = spark.animate(
            [{ transform: 'translate(0,0)', opacity: 1 }, { transform: `translate(${Math.cos(angle) * dist}px,${Math.sin(angle) * dist}px)`, opacity: 0 }],
            { duration: 550, easing: 'steps(6)', fill: 'both' },
        );
        animation.onfinish = () => spark.remove();
    }
}

/** Dibuja los efectos de una acción. `oldRects` son las posiciones antes de aplicarla. */
export function playVisuals(root, layer, visuals, oldRects) {
    const rects = captureRects(root);
    visuals.dying.forEach((uid) => {
        const r = oldRects[uid];
        if (r) burst(layer, r);
    });
    const perKey = {};
    visuals.floats.forEach((f) => {
        const r = rects[f.key] || oldRects[f.key];
        if (!r) return;
        perKey[f.key] = (perKey[f.key] ?? -1) + 1;
        spawnFloat(layer, r, f.text, f.kind, perKey[f.key]);
    });
    if (visuals.shake && !reducedMotion()) {
        const table = root.querySelector('.table');
        if (table) {
            table.classList.remove('shake');
            void table.offsetWidth;
            table.classList.add('shake');
        }
    }
}

/** El atacante se lanza hacia su objetivo; el golpe se aplica a mitad del movimiento. */
let skipPending = null;
/** Un toque salta el golpe en curso. */
export const skipLunge = () => skipPending?.();

export function lunge(root, attackerKey, targetKey) {
    if (reducedMotion()) return Promise.resolve();
    const a = keyEl(root, attackerKey);
    const b = keyEl(root, targetKey);
    if (!a || !b) return Promise.resolve();
    const ra = a.getBoundingClientRect();
    const rb = b.getBoundingClientRect();
    const dx = (rb.left + rb.width / 2 - ra.left - ra.width / 2) * 0.75;
    const dy = (rb.top + rb.height / 2 - ra.top - ra.height / 2) * 0.75;
    a.style.zIndex = 5;
    // El golpe dura 0,6 s (GAP-090).
    const anim = a.animate([{ transform: 'translate(0,0)' }, { transform: `translate(${dx}px,${dy}px)`, offset: 0.55 }, { transform: 'translate(0,0)' }], { duration: 600, easing: 'steps(8)' });

    return new Promise((resolve) => {
        const done = () => {
            clearTimeout(timer);
            skipPending = null;
            anim.cancel?.();
            resolve();
        };
        const timer = setTimeout(done, 600);
        skipPending = done;
    });
}
