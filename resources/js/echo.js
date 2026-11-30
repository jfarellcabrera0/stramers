import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Cliente de tiempo real (ADR-0008): Laravel Echo contra Reverb, que habla el protocolo de Pusher.
 * Se configura con las variables VITE_REVERB_* (ver .env.example). Sin clave, no hay tiempo real y devuelve null.
 */
export function createEcho(env = import.meta.env) {
    if (!env.VITE_REVERB_APP_KEY) {
        return null;
    }

    const scheme = env.VITE_REVERB_SCHEME ?? 'http';
    const port = Number(env.VITE_REVERB_PORT ?? (scheme === 'https' ? 443 : 8080));

    return new Echo({
        broadcaster: 'reverb',
        key: env.VITE_REVERB_APP_KEY,
        wsHost: env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        // La autorización de canales privados usa la sesión web (cookie + CSRF) en POST /broadcasting/auth.
        authEndpoint: '/broadcasting/auth',
        Pusher,
    });
}

let instance;

/** Una sola conexión por pestaña, compartida entre pantallas. */
export function getEcho() {
    if (instance === undefined) {
        instance = createEcho();
    }

    return instance;
}
