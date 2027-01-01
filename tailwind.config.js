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

/** A type step that follows the reader's text size (resources/css/app.css). */
const scaled = (rem) => `calc(${rem}rem * var(--text-scale, 1))`;
const step = (size, leading) => [scaled(size), { lineHeight: scaled(leading) }];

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
            // A bare `border` or `divide-y` takes the token, not the default light gray.
            borderColor: { DEFAULT: token('border') },
            fontSize: {
                // The smallest step never goes below 12px (PRD-06 DS-8).
                xs: [`max(0.75rem, ${scaled(0.75)})`, { lineHeight: `max(1rem, ${scaled(1)})` }],
                sm: step(0.875, 1.25),
                base: step(1, 1.5),
                lg: step(1.125, 1.75),
                xl: step(1.25, 1.75),
                '2xl': step(1.5, 2),
                '3xl': step(1.875, 2.25),
            },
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
