// Feedback al jugar una carta según su rareza (v0.6/03, GAP-090). Cada rareza reproduce solo su efecto:
// común: vuelo en arco 280 ms y POP; rara: + anillo azul y 6 chispas; épica: + onda de choque, sacudida de 4 px y
// oscurecimiento; legendaria: cae desde arriba con rayos y 24 partículas; su brillo se queda en el tablero (CSS).
// Con prefers-reduced-motion no hay vuelo, rayos, sacudidas ni partículas: la carta aparece en su hueco.
import { useAnimations } from './useAnimations.js';

export const FLIGHT_MS = 280;
export const RARITY_SPARKS = { comun: 0, rara: 6, epica: 0, legendaria: 24 };
// Curva continua de todos los efectos (v0.6/65).
const EASE_OUT = 'cubic-bezier(.22,.61,.36,1)';
const COLORS = { rara: '#4aa3ff', epica: '#b56cff', legendaria: '#ffa62b' };

function fx(layer, cls, rect, css, frames, duration) {
    const el = document.createElement('div');
    el.className = cls;
    el.style.cssText = `position:absolute;left:${rect.left + rect.width / 2}px;top:${rect.top + rect.height / 2}px;${css}`;
    layer.appendChild(el);
    const a = el.animate?.(frames, { duration, easing: EASE_OUT, fill: 'both' });
    if (a) a.onfinish = () => el.remove();
    else el.remove();
}

function sparks(layer, rect, n, color) {
    for (let i = 0; i < n; i++) {
        const ang = (i / n) * Math.PI * 2;
        const d = 40 + (i % 3) * 14;
        fx(layer, 'spark rarity-spark', rect, `background:${color};margin:-3px 0 0 -3px`,
            [{ transform: 'translate(0,0)', opacity: 1 }, { transform: `translate(${Math.cos(ang) * d}px,${Math.sin(ang) * d}px)`, opacity: 0 }], 420);
    }
}

/** @param {string} key data-key del hueco donde aterriza ('center' si es un hechizo) */
export function playRarity(root, layer, rarity, rect, key) {
    const anim = useAnimations();
    if (anim.reducedMotion || !rect || !layer) return;
    const el = key === 'center' ? null : root.querySelector(`[data-key="${key}"]`);
    const color = COLORS[rarity];

    if (rarity === 'legendaria') {
        if (el) anim.play('slide', el, { parallel: true, duration: FLIGHT_MS, frames: [{ transform: 'translateY(-160px)', opacity: 0 }, { transform: 'none', opacity: 1 }] });
        for (let i = 0; i < 3; i++) {
            fx(layer, 'rarity-ray', rect, `width:4px;height:140px;margin:-140px 0 0 ${(i - 1) * 28}px;background:${color}`, [{ opacity: 1 }, { opacity: 0 }], 360);
        }
        sparks(layer, rect, RARITY_SPARKS.legendaria, color);

        return;
    }
    if (el) anim.play('pop', el, { parallel: true, duration: FLIGHT_MS, frames: [{ transform: 'translateY(50px) scale(.85)', opacity: 0.4 }, { transform: 'translateY(-14px) scale(1.1)', opacity: 1, offset: 0.7 }, { transform: 'none', opacity: 1 }] });
    if (rarity === 'rara') {
        fx(layer, 'rarity-ring', rect, `width:60px;height:60px;margin:-30px 0 0 -30px;border:3px solid ${color}`, [{ transform: 'scale(.4)', opacity: 1 }, { transform: 'scale(1.6)', opacity: 0 }], 400);
        sparks(layer, rect, RARITY_SPARKS.rara, color);
    } else if (rarity === 'epica') {
        fx(layer, 'rarity-shock', rect, `width:60px;height:60px;margin:-30px 0 0 -30px;border:4px solid ${color}`, [{ transform: 'scale(.3)', opacity: 1 }, { transform: 'scale(3.5)', opacity: 0 }], 450);
        const table = root.querySelector('.table');
        if (table) anim.play('shake', table, { parallel: true, px: 4 });
        fx(layer, 'rarity-dim', { left: 0, top: 0, width: 0, height: 0 }, 'position:fixed;inset:0;width:auto;height:auto;background:#000;pointer-events:none', [{ opacity: 0 }, { opacity: 0.45, offset: 0.3 }, { opacity: 0 }], 300);
    }
}
