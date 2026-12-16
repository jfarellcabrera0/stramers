// Efecto al revelar una carta según su rareza (v0.6/05, «Al revelar en el sobre»). Solo presentación:
// la rareza la decide el servidor y llega en la carta. Las duraciones salen de la dirección de arte.
export const FLIP_MS = 450; // GIRO

export const EFFECTS = {
    comun: { pop: true, halo: false, ring: false, wave: false, particles: 0, shake: 0, hitstop: 0, slowmo: 0, flash: false, rays: false },
    rara: { pop: false, halo: true, ring: true, wave: false, particles: 0, shake: 2, hitstop: 0, slowmo: 0, flash: false, rays: false },
    epica: { pop: false, halo: false, ring: false, wave: true, particles: 12, shake: 4, hitstop: 60, slowmo: 0, flash: false, rays: false },
    legendaria: { pop: false, halo: false, ring: false, wave: false, particles: 0, shake: 8, hitstop: 0, slowmo: 250, flash: true, rays: true },
};

export const effectFor = (rarity) => EFFECTS[rarity] ?? EFFECTS.comun;

/** Duración del giro: la legendaria lo hace en cámara lenta (+250 ms). */
export const flipDuration = (rarity) => FLIP_MS + effectFor(rarity).slowmo;

/** Con movimiento reducido no hay sacudida, destello, rayos ni partículas: solo queda la carta girada. */
export function visibleEffect(rarity, reduced) {
    const fx = effectFor(rarity);
    if (!reduced) return fx;
    return { ...EFFECTS.comun, pop: false, halo: fx.halo, ring: fx.ring };
}
