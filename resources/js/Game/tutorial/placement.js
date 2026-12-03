// Dónde van el aviso del tutorial y su foco (CAP22-F01-AC06). Puro: sin DOM, para comprobarlo con medidas de una pantalla de 390 px.

const GAP = 12; // separación entre lo señalado y el aviso (cabe la flecha)
const MARGIN = 16; // margen lateral de la pantalla
const MAX_WIDTH = 320;

/** El selector de lo que señala un paso (`highlight` de steps.js). */
export function selectorFor(highlight) {
    const [kind, arg] = highlight.split(':');
    if (kind === 'hand') return `[data-hand="${arg}"]`;
    if (kind === 'unit') return `[data-unit="${arg}"]`;
    if (kind === 'end-turn') return '#endTurn';

    return `[data-tut="${kind}"]`;
}

/**
 * Coloca la burbuja arriba o abajo de lo señalado, donde quepa entera sin taparlo (nunca encima). Si no cabe en ninguno de los dos
 * lados, la deja en el lado con más sitio y recortada al borde: preferible a tapar lo señalado. Devuelve la posición en píxeles de
 * la ventana, el lado y dónde queda la flecha respecto a la burbuja (`arrowLeft`).
 *
 * @param {{top: number, left: number, width: number, height: number}} target rectángulo señalado
 * @param {{width: number, height: number}} bubble medidas de la burbuja
 * @param {{width: number, height: number}} viewport pantalla visible
 */
export function placeBubble(target, bubble, viewport) {
    const width = Math.min(MAX_WIDTH, viewport.width - 2 * MARGIN, bubble.width);
    const below = viewport.height - (target.top + target.height) - GAP;
    const above = target.top - GAP;
    const side = below >= bubble.height || below >= above ? 'below' : 'above';
    const room = side === 'below' ? below : above;
    const height = Math.min(bubble.height, Math.max(room, 0));
    const top = side === 'below' ? target.top + target.height + GAP : target.top - GAP - height;
    const centre = target.left + target.width / 2;
    const left = Math.min(Math.max(centre - width / 2, MARGIN), viewport.width - MARGIN - width);

    return { side, top, left, width, height, arrowLeft: Math.min(Math.max(centre - left, 16), width - 16) };
}
