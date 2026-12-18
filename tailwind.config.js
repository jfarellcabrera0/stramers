import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

// Tailwind 3 no genera modificadores de opacidad (`bg-panel/90`) sobre colores `var(--x)` con hex (v0.6/59).
const withAlpha = (name) => `color-mix(in srgb, var(--${name}) calc(<alpha-value> * 100%), transparent)`;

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
                ink: withAlpha('ink'),
                panel: withAlpha('panel'),
                'panel-2': withAlpha('panel-2'),
                line: withAlpha('line'),
                text: withAlpha('text'),
                muted: withAlpha('muted'),
                live: withAlpha('live'),
                ok: withAlpha('ok'),
                coin: withAlpha('coin'),
                action: withAlpha('action'),
                neon: withAlpha('neon'),
            },
            // `text-live` usa el token claro: el rojo de fondo no llega a 4,5:1 sobre los paneles (CAP21-F01-AC01).
            textColor: {
                live: 'var(--live-text)',
            },
            boxShadow: {
                pixel: '3px 3px 0 var(--shadow)',
                'pixel-lg': '4px 4px 0 var(--shadow)',
            },
        },
    },

    plugins: [forms, typography],
};
