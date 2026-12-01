import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/** Valor actual de la cookie XSRF-TOKEN, o ''. Laravel la renueva al iniciar sesión, así que se lee en cada petición. */
export function xsrfToken(cookie = typeof document === 'undefined' ? '' : document.cookie) {
    const match = cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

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
        // Autorización de canales privados con la sesión web. Echo copia el token CSRF del meta una sola vez al
        // construirse y Fortify lo regenera al iniciar sesión (Inertia no recarga): se envía el de la cookie XSRF-TOKEN
        // en cada petición. `Accept: application/json` hace que un visitante reciba 401 y no una redirección.
        channelAuthorization: {
            endpoint: '/broadcasting/auth',
            transport: 'ajax',
            headersProvider: () => ({ 'X-XSRF-TOKEN': xsrfToken(), Accept: 'application/json' }),
        },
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

/** Descarta la instancia (tras desconectarla) para que la siguiente sesión cree una conexión nueva. */
export function discardEcho() {
    instance = undefined;
}
