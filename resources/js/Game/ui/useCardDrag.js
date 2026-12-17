// Arrastrar una carta de la mano a su zona de soltado (v0.6/02, GAP-090). Solo presenta: jugar sigue siendo `playFromHand`,
// que sale de `legalActions`. El arrastre se hace con puntero (ratón, lápiz o dedo); el clic y la pulsación larga siguen igual.
const THRESHOLD = 8; // px antes de considerar que es un arrastre y no un toque

/** Zona donde se puede soltar la carta: las unidades en tu mesa, el resto en el centro. */
export const dropZoneFor = (card) => (card?.isUnit ? 'board' : 'mid');

const defaultZoneAt = (x, y) => document.elementFromPoint?.(x, y)?.closest?.('[data-drop]')?.dataset.drop ?? null;
const reduced = () => !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/**
 * @param {{ui: object, cardAt: (idx: number) => object|undefined, canPlayCard: (idx: number) => boolean,
 *   play: (idx: number) => void, zoneAt?: (x: number, y: number) => string|null}} options
 *   `ui.drag` es `{idx, zone, over, dx, dy, tilt}` mientras se arrastra, `null` si no.
 */
export function useCardDrag({ ui, cardAt, canPlayCard, play, zoneAt = defaultZoneAt }) {
    let start = null;
    let justDropped = false;

    function onDown(e) {
        justDropped = false;
        const el = e.target.closest?.('[data-hand]');
        const idx = el ? +el.dataset.hand : -1;
        start = idx >= 0 && canPlayCard(idx) ? { idx, x: e.clientX, y: e.clientY } : null;
    }

    function onMove(e) {
        if (!start) return;
        const dx = e.clientX - start.x;
        const dy = e.clientY - start.y;
        if (!ui.drag && Math.hypot(dx, dy) < THRESHOLD) return;
        const zone = dropZoneFor(cardAt(start.idx));
        const over = zoneAt(e.clientX, e.clientY) === zone;
        // La carta se inclina hacia la zona (arriba) según hacia dónde se mueve; con movimiento reducido no se inclina.
        const tilt = reduced() ? 0 : Math.max(-8, Math.min(8, dx / 12)) * (dy < 0 ? 1 : 0);
        ui.sel = null;
        ui.drag = { idx: start.idx, zone, over, dx, dy, tilt };
    }

    function onUp() {
        const drag = ui.drag;
        start = null;
        ui.drag = null;
        if (!drag) return;
        justDropped = true; // el clic que sigue al soltar no debe activar la carta
        if (drag.over && canPlayCard(drag.idx)) play(drag.idx);
    }

    function onCancel() {
        start = null;
        ui.drag = null;
    }

    /** Verdadero una vez tras soltar: el `click` del mismo gesto se ignora. */
    const consumeDrop = () => {
        const v = justDropped;
        justDropped = false;

        return v;
    };

    return { onDown, onMove, onUp, onCancel, consumeDrop };
}
