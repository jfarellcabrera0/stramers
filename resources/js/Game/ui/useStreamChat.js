// Chat del directo: mensajes simulados que reaccionan a la partida. No es mensajería entre jugadores.
import { onBeforeUnmount, ref } from 'vue';
import { colorOf, LINES, messagesFor, replyPool, VIEWERS } from './chat.js';

const pick = (list) => list[Math.floor(Math.random() * list.length)];
const MAX_CHAT = 120;

export function useStreamChat() {
    const chat = ref([]);
    const timers = new Set();

    /** Ejecuta `fn` tras `ms`; los pendientes se cancelan al salir de la pantalla. */
    const later = (fn, ms) => {
        const id = setTimeout(() => { timers.delete(id); fn(); }, ms);
        timers.add(id);
    };

    const pushChat = (message) => {
        chat.value = [...chat.value, message].slice(-MAX_CHAT);
    };
    const fake = (text, extra = {}) => {
        const user = extra.user ?? pick(VIEWERS);
        pushChat({ user, color: colorOf(user), text, ...extra });
    };
    const react = (reaction) => messagesFor(reaction).forEach((text, i) => later(() => fake(text), 250 + i * (350 + Math.random() * 500)));
    const sendChat = (text) => {
        const clean = text.trim();
        if (!clean) return;
        pushChat({ user: 'Tú', color: 'var(--live)', text: clean, streamer: true });
        const replies = replyPool(clean);
        later(() => fake(pick(replies)), 700 + Math.random() * 800);
        if (Math.random() < 0.5) later(() => fake(pick(replies)), 1500 + Math.random() * 900);
    };

    const ambient = setInterval(() => {
        if (Math.random() < 0.45) fake(pick(LINES.ambient));
    }, 3500);
    onBeforeUnmount(() => {
        clearInterval(ambient);
        timers.forEach(clearTimeout);
    });

    return { chat, later, pushChat, fake, react, sendChat, pick };
}
