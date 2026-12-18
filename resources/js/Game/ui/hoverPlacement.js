/** Sitio de la vista previa flotante junto a una carta, sin salirse de la ventana (v0.6/62). */
export function placePreview(rect, size, view, gap = 12) {
    const right = rect.right + gap;
    const left = rect.left - gap - size.w;
    let x = right + size.w <= view.w ? right : left;
    x = Math.max(0, Math.min(x, view.w - size.w));
    const y = Math.max(0, Math.min(rect.top + rect.height / 2 - size.h / 2, view.h - size.h));

    return { x, y };
}
