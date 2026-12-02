import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['VT323', ...defaultTheme.fontFamily.mono],
                display: ['"Press Start 2P"', '"Courier New"', 'monospace'],
                body: ['VT323', '"Courier New"', 'monospace'],
            },
            colors: {
                ink: 'var(--ink)',
                panel: 'var(--panel)',
                'panel-2': 'var(--panel-2)',
                line: 'var(--line)',
                text: 'var(--text)',
                muted: 'var(--muted)',
                live: 'var(--live)',
                ok: 'var(--ok)',
                coin: 'var(--coin)',
            },
            // `text-live` usa el token claro: el rojo de fondo no llega a 4,5:1 sobre los paneles (CAP21-F01-AC01).
            textColor: {
                live: 'var(--live-text)',
            },
            // Escala tipográfica (estilo.md, «Tamaños y contraste»): lectura >= 16 px; rótulos Press Start 2P >= 9 px.
            fontSize: {
                read: ['18px', '1.15'],
                'read-min': ['16px', '1.15'],
                label: ['10px', '1.4'],
            },
            boxShadow: {
                pixel: '3px 3px 0 var(--shadow)',
                'pixel-lg': '4px 4px 0 var(--shadow)',
            },
        },
    },

    plugins: [forms, typography],
};
