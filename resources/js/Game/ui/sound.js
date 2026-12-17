// Fachada de compatibilidad sobre `@/audio` (sustituye al chiptune anterior). Desactivado por defecto.
import { sfx, music, setEnabled, isEnabled } from '@/audio';

export const sound = {
    get on() {
        return isEnabled();
    },
    toggle() {
        const on = setEnabled(!isEnabled());
        if (on) sfx.play('turno');
        else music.stop();

        return on;
    },
    play(name) {
        sfx.play(name);
    },
};
