import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import plugin from 'tailwindcss/plugin';

/** A color backed by the RGB channels of a token in resources/css/app.css. */
const token = (name) => `rgb(var(--color-${name}) / <alpha-value>)`;

const status = (name) => ({
    DEFAULT: token(name),
    subtle: token(`${name}-subtle`),
    text: token(`${name}-text`),
});

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js}',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Quoted: an unquoted name with a lone digit voids the whole declaration.
                sans: ['"Source Sans 3 Variable"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                canvas: token('canvas'),
                surface: {
                    DEFAULT: token('surface'),
                    raised: token('surface-raised'),
                    sunken: token('surface-sunken'),
                },
                border: { DEFAULT: token('border'), strong: token('border-strong') },
                text: token('text'),
                muted: token('text-muted'),
                subtle: token('text-subtle'),
                accent: {
                    DEFAULT: token('accent'),
                    hover: token('accent-hover'),
                    contrast: token('accent-contrast'),
                    subtle: token('accent-subtle'),
                },
                focus: token('focus'),
                success: status('success'),
                warning: status('warning'),
                danger: { ...status('danger'), contrast: token('danger-contrast') },
                info: status('info'),
            },
        },
    },

    plugins: [
        forms,
        // Touch screens and narrow viewports get 44px targets (DS-12).
        plugin(({ addVariant }) => addVariant('touch', '@media (pointer: coarse), (max-width: 639px)')),
    ],
};
