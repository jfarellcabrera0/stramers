// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';

const options = [];
vi.mock('laravel-echo', () => ({
    default: class {
        constructor(o) {
            options.push(o);
        }
    },
}));
vi.mock('pusher-js', () => ({ default: class {} }));

import { createEcho, xsrfToken } from '../echo';

describe('echo', () => {
    beforeEach(() => {
        options.length = 0;
        document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    });

    it('CAP18_F01_AC01 sin VITE_REVERB_APP_KEY no hay tiempo real', () => {
        expect(createEcho({})).toBeNull();
    });

    it('CAP18_F01_AC01 se configura con las variables VITE_REVERB_*', () => {
        createEcho({ VITE_REVERB_APP_KEY: 'k', VITE_REVERB_HOST: 'ws.example.com', VITE_REVERB_PORT: '443', VITE_REVERB_SCHEME: 'https' });

        expect(options[0]).toMatchObject({ broadcaster: 'reverb', key: 'k', wsHost: 'ws.example.com', wssPort: 443, forceTLS: true });
    });

    it('CAP18_F01_AC01 la autorización del canal envía el XSRF-TOKEN actual de la cookie en cada petición', () => {
        createEcho({ VITE_REVERB_APP_KEY: 'k' });
        const { headersProvider, endpoint } = options[0].channelAuthorization;
        expect(endpoint).toBe('/broadcasting/auth');

        // Sin recargar, Fortify regenera el token al iniciar sesión: la siguiente petición lleva el nuevo.
        document.cookie = 'XSRF-TOKEN=antes%3D';
        expect(headersProvider()['X-XSRF-TOKEN']).toBe('antes=');
        document.cookie = 'XSRF-TOKEN=despues%3D';
        expect(headersProvider()['X-XSRF-TOKEN']).toBe('despues=');
        expect(headersProvider().Accept).toBe('application/json');
    });

    it('CAP18_F01_AC01 xsrfToken devuelve cadena vacía sin cookie', () => {
        expect(xsrfToken('a=1; b=2')).toBe('');
        expect(xsrfToken('a=1; XSRF-TOKEN=x%2By')).toBe('x+y');
    });
});
